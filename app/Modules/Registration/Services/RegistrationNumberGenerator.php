<?php

namespace App\Modules\Registration\Services;

use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use App\Modules\Registration\Models\Registration;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Generator nomor pendaftaran yang aman terhadap request bersamaan.
 *
 * Generator berjalan di dalam transaksi database. Pada PostgreSQL digunakan
 * advisory lock per-prefix sehingga dua request tidak dapat menghitung urutan
 * yang sama. Unique constraint pada kolom registration_number menjadi lapisan
 * pengaman terakhir; RegistrationService akan mencoba ulang bila terjadi
 * konflik.
 */
class RegistrationNumberGenerator
{
    public function __construct(private readonly ApplicationSettingsService $settings) {}

    public function generate(): string
    {
        $numbering = $this->settings->numbering();

        return DB::transaction(function () use ($numbering): string {
            $format = (string) $numbering['registration_number_format'];

            if (! str_contains($format, '{sequence}')) {
                throw new InvalidArgumentException('Format nomor pendaftaran wajib memuat token {sequence}.');
            }

            [$before, $after] = explode('{sequence}', $format, 2);

            if ($after !== '') {
                throw new InvalidArgumentException('Token {sequence} harus berada di akhir format nomor pendaftaran.');
            }

            $prefix = $this->render($before, $numbering);
            $this->acquireLock($prefix);

            $length = max((int) $numbering['registration_number_sequence_length'], 1);
            $sequence = $this->nextSequence($prefix);
            $candidate = $prefix.str_pad((string) $sequence, $length, '0', STR_PAD_LEFT);

            while (Registration::query()->where('registration_number', $candidate)->exists()) {
                $sequence++;
                $candidate = $prefix.str_pad((string) $sequence, $length, '0', STR_PAD_LEFT);
            }

            return $candidate;
        });
    }

    /**
     * @param  array<string, mixed>  $numbering
     */
    private function render(string $template, array $numbering): string
    {
        return strtr($template, [
            '{prefix}' => (string) $numbering['registration_number_prefix'],
            '{org}' => (string) $numbering['registration_number_organization_code'],
            '{year}' => now()->format('Y'),
            '{month}' => now()->format('m'),
            '{day}' => now()->format('d'),
        ]);
    }

    private function acquireLock(string $prefix): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::select('select pg_advisory_xact_lock(?)', [abs(crc32($prefix))]);
    }

    private function nextSequence(string $prefix): int
    {
        $latest = Registration::query()
            ->whereNotNull('registration_number')
            ->where('registration_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('registration_number');

        if (! $latest) {
            return 1;
        }

        $suffix = substr((string) $latest, strlen($prefix));

        return ctype_digit($suffix) ? ((int) $suffix) + 1 : 1;
    }
}
