<?php

namespace App\Modules\Payments\Services;

use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Generator nomor invoice yang aman terhadap request bersamaan.
 *
 * Harus dipanggil di dalam transaksi database. PostgreSQL advisory lock
 * transaksi mencegah dua request menghitung urutan yang sama; unique index
 * invoice_number menjadi pengaman terakhir (service mencoba ulang).
 */
class InvoiceNumberGenerator
{
    public function __construct(private readonly ApplicationSettingsService $settings) {}

    public function generate(?string $date = null): string
    {
        $numbering = $this->settings->numbering();
        $date = $date ?: now('Asia/Jakarta')->format('Y-m-d');
        $format = (string) $numbering['invoice_number_format'];
        $prefix = (string) $numbering['invoice_number_prefix'];
        $year = substr($date, 0, 4);
        $month = substr($date, 5, 2);

        if (! str_contains($format, '{sequence}')) {
            throw new InvalidArgumentException('Format nomor invoice wajib memuat token {sequence}.');
        }

        $rendered = str_replace(
            ['{prefix}', '{year}', '{month}', '{day}'],
            [$prefix, $year, $month, substr($date, 8, 2)],
            $format,
        );

        [$before, $after] = explode('{sequence}', $rendered, 2);

        if (str_contains($after, '{sequence}')) {
            throw new InvalidArgumentException('Format nomor invoice hanya boleh memiliki satu token {sequence}.');
        }

        $key = 'invoices:'.$before;

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::selectOne('SELECT pg_advisory_xact_lock(hashtext(?)) AS locked', [$key]);
        }

        $length = max(4, (int) $numbering['invoice_number_sequence_length']);
        $latest = DB::table('invoices')
            ->where('invoice_number', 'like', $before.'%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $next = 1;

        if (is_string($latest) && str_starts_with($latest, $before)) {
            $middle = substr($latest, strlen($before));
            $suffix = $after !== '' && str_ends_with($middle, $after)
                ? substr($middle, 0, -strlen($after))
                : $middle;
            $next = ctype_digit($suffix) ? ((int) $suffix) + 1 : 1;
        }

        do {
            $candidate = $before.str_pad((string) $next, $length, '0', STR_PAD_LEFT).$after;
            $exists = DB::table('invoices')->where('invoice_number', $candidate)->exists();
            $next++;
        } while ($exists);

        return $candidate;
    }
}
