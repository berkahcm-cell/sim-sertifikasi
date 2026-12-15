<?php

namespace App\Modules\AssessmentScheduling\Services;

use App\Modules\Scheduling\Models\AssessmentSchedule;
use Illuminate\Support\Facades\DB;

/**
 * Generator nomor jadwal yang aman terhadap request bersamaan.
 *
 * Nomor memakai prefix JAD-YYYYMMDD- dan urutan harian. PostgreSQL advisory
 * lock mencegah dua request menghitung urutan yang sama; unique constraint
 * pada schedule_number menjadi pengaman terakhir.
 */
class ScheduleNumberGenerator
{
    public function generate(): string
    {
        return DB::transaction(function (): string {
            $prefix = 'JAD-'.now()->format('Ymd').'-';

            if (DB::getDriverName() === 'pgsql') {
                DB::select('select pg_advisory_xact_lock(?)', [abs(crc32($prefix))]);
            }

            $latest = AssessmentSchedule::query()
                ->where('schedule_number', 'like', $prefix.'%')
                ->orderByDesc('id')
                ->value('schedule_number');

            $sequence = 1;

            if ($latest) {
                $suffix = substr((string) $latest, strlen($prefix));
                $sequence = ctype_digit($suffix) ? ((int) $suffix) + 1 : 1;
            }

            $candidate = $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);

            while (AssessmentSchedule::query()->where('schedule_number', $candidate)->exists()) {
                $sequence++;
                $candidate = $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            }

            return $candidate;
        });
    }
}
