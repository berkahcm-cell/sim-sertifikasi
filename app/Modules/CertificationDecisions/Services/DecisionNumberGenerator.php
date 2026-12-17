<?php

namespace App\Modules\CertificationDecisions\Services;

use Illuminate\Support\Facades\DB;

/**
 * Generator nomor keputusan sertifikasi: KEP-YYYYMMDD-####.
 *
 * Harus dipanggil di dalam transaksi database. PostgreSQL advisory lock
 * transaksi mencegah nomor ganda saat dua permintaan berjalan bersamaan.
 */
class DecisionNumberGenerator
{
    public function generate(?string $date = null): string
    {
        $date = $date ?: now('Asia/Jakarta')->format('Ymd');
        $prefix = 'KEP-'.$date.'-';

        $key = 'certification_decisions:'.$prefix;

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::selectOne('SELECT pg_advisory_xact_lock(hashtext(?)) AS locked', [$key]);
        }

        $latest = DB::table('certification_decisions')
            ->where('decision_number', 'like', $prefix.'%')
            ->orderByDesc('decision_number')
            ->value('decision_number');

        $next = 1;

        if (is_string($latest) && str_starts_with($latest, $prefix)) {
            $suffix = substr($latest, strlen($prefix));
            $next = ctype_digit($suffix) ? ((int) $suffix) + 1 : 1;
        }

        // Pastikan nomor belum terpakai meskipun format lama bercampur.
        do {
            $candidate = $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $exists = DB::table('certification_decisions')
                ->where('decision_number', $candidate)
                ->exists();
            $next++;
        } while ($exists);

        return $candidate;
    }
}
