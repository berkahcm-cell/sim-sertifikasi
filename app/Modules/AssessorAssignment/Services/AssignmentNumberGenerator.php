<?php

namespace App\Modules\AssessorAssignment\Services;

use App\Modules\Scheduling\Models\ScheduleAssessor;
use Illuminate\Support\Facades\DB;

/**
 * Generator nomor penugasan asesor harian, aman untuk request bersamaan.
 */
class AssignmentNumberGenerator
{
    public function generate(): string
    {
        return DB::transaction(function (): string {
            $prefix = 'TGS-'.now()->format('Ymd').'-';

            if (DB::getDriverName() === 'pgsql') {
                DB::select('select pg_advisory_xact_lock(?)', [abs(crc32($prefix))]);
            }

            $latest = ScheduleAssessor::query()
                ->where('assignment_number', 'like', $prefix.'%')
                ->orderByDesc('id')
                ->value('assignment_number');

            $sequence = 1;

            if ($latest) {
                $suffix = substr((string) $latest, strlen($prefix));
                $sequence = ctype_digit($suffix) ? ((int) $suffix) + 1 : 1;
            }

            $candidate = $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);

            while (ScheduleAssessor::query()->where('assignment_number', $candidate)->exists()) {
                $sequence++;
                $candidate = $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            }

            return $candidate;
        });
    }
}
