<?php

namespace App\Modules\AssessmentResults\Services;

use Illuminate\Support\Facades\DB;

class ResultNumberGenerator
{
    public function generate(): string
    {
        $prefix = 'HAS-'.now()->format('Ymd').'-';

        $latest = DB::table('assessment_results')
            ->where('result_number', 'like', $prefix.'%')
            ->orderByDesc('result_number')
            ->value('result_number');

        $sequence = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
