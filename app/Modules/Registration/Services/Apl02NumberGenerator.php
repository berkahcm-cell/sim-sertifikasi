<?php

namespace App\Modules\Registration\Services;

use App\Modules\Registration\Models\Apl02Form;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Generator nomor formulir APL-02 yang aman terhadap request bersamaan.
 *
 * Generator berjalan di dalam transaksi database. Pada PostgreSQL dipakai
 * advisory lock per-prefix agar dua request tidak menghitung urutan yang sama.
 * Unique constraint pada kolom form_number menjadi lapisan pengaman terakhir;
 * Apl02Service mencoba ulang bila terjadi konflik.
 */
class Apl02NumberGenerator
{
    public function generate(): string
    {
        return DB::transaction(function (): string {
            $format = (string) config('sim_serti.apl02_number.format', 'APL02/{org}/{year}/{sequence}');

            if (! str_contains($format, '{sequence}')) {
                throw new InvalidArgumentException('Format nomor APL-02 wajib memuat token {sequence}.');
            }

            [$before, $after] = explode('{sequence}', $format, 2);

            if ($after !== '') {
                throw new InvalidArgumentException('Token {sequence} harus berada di akhir format nomor APL-02.');
            }

            $prefix = $this->render($before);
            $this->acquireLock($prefix);

            $length = max((int) config('sim_serti.apl02_number.sequence_length', 6), 1);
            $sequence = $this->nextSequence($prefix);
            $candidate = $prefix.str_pad((string) $sequence, $length, '0', STR_PAD_LEFT);

            while (Apl02Form::query()->where('form_number', $candidate)->exists()) {
                $sequence++;
                $candidate = $prefix.str_pad((string) $sequence, $length, '0', STR_PAD_LEFT);
            }

            return $candidate;
        });
    }

    private function render(string $template): string
    {
        return strtr($template, [
            '{prefix}' => (string) config('sim_serti.apl02_number.prefix', 'APL02'),
            '{org}' => (string) config('sim_serti.apl02_number.organization_code', 'KOM'),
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
        $latest = Apl02Form::query()
            ->whereNotNull('form_number')
            ->where('form_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('form_number');

        if (! $latest) {
            return 1;
        }

        $suffix = substr((string) $latest, strlen($prefix));

        return ctype_digit($suffix) ? ((int) $suffix) + 1 : 1;
    }
}
