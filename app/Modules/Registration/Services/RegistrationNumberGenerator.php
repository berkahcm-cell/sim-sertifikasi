<?php

namespace App\Modules\Registration\Services;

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
    public function generate(): string
    {
        return DB::transaction(function (): string {
            $format = (string) config('sim_serti.registration_number.format', 'REG/{org}/{year}/{sequence}');

            if (! str_contains($format, '{sequence}')) {
                throw new InvalidArgumentException('Format nomor pendaftaran wajib memuat token {sequence}.');
            }

            [$before, $after] = explode('{sequence}', $format, 2);

            if ($after !== '') {
                throw new InvalidArgumentException('Token {sequence} harus berada di akhir format nomor pendaftaran.');
            }

            $prefix = $this->render($before);
            $this->acquireLock($prefix);

            $length = max((int) config('sim_serti.registration_number.sequence_length', 6), 1);
            $sequence = $this->nextSequence($prefix);
            $candidate = $prefix.str_pad((string) $sequence, $length, '0', STR_PAD_LEFT);

            while (Registration::query()->where('registration_number', $candidate)->exists()) {
                $sequence++;
                $candidate = $prefix.str_pad((string) $sequence, $length, '0', STR_PAD_LEFT);
            }

            return $candidate;
        });
    }

    private function render(string $template): string
    {
        return strtr($template, [
            '{prefix}' => (string) config('sim_serti.registration_number.prefix', 'REG'),
            '{org}' => (string) config('sim_serti.registration_number.organization_code', 'KOM'),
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
