<?php

namespace App\Modules\AssessmentExecution\Services;

use App\Modules\Assessment\Models\Assessment;
use Illuminate\Support\Facades\DB;

class ExecutionNumberGenerator
{
    public function generate(): string
    {
        $prefix = 'EKS-'.now()->format('Ymd').'-';
        $latest = Assessment::query()
            ->where('execution_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('execution_number')
            ->value('execution_number');

        $sequence = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    public function generateEvidenceNumber(): string
    {
        $prefix = 'BKT-'.now()->format('Ymd').'-';
        $latest = DB::table('assessment_evidences')
            ->where('evidence_number', 'like', $prefix.'%')
            ->orderByDesc('evidence_number')
            ->value('evidence_number');

        $sequence = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
