<?php

namespace App\Modules\Payments\Services;

use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use Illuminate\Support\Facades\DB;

/**
 * Generator nomor pembayaran: PAY/YYYY/000001 (konfigurabel).
 */
class PaymentNumberGenerator
{
    public function __construct(private readonly ApplicationSettingsService $settings) {}

    public function generate(?string $date = null): string
    {
        $numbering = $this->settings->numbering();
        $date = $date ?: now('Asia/Jakarta')->format('Y-m-d');
        $prefix = (string) $numbering['payment_number_prefix'];
        $year = substr($date, 0, 4);
        $format = (string) $numbering['payment_number_format'];
        $rendered = str_replace(
            ['{prefix}', '{year}', '{month}', '{day}'],
            [$prefix, $year, substr($date, 5, 2), substr($date, 8, 2)],
            $format,
        );

        [$before, $after] = explode('{sequence}', $rendered, 2);
        $key = 'payments:'.$before;

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::selectOne('SELECT pg_advisory_xact_lock(hashtext(?)) AS locked', [$key]);
        }

        $length = max(4, (int) $numbering['payment_number_sequence_length']);
        $latest = DB::table('payments')
            ->where('payment_number', 'like', $before.'%')
            ->orderByDesc('payment_number')
            ->value('payment_number');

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
            $exists = DB::table('payments')->where('payment_number', $candidate)->exists();
            $next++;
        } while ($exists);

        return $candidate;
    }
}
