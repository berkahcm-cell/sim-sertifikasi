<?php

namespace App\Modules\AssessmentResults\Services;

use App\Enums\AssessorRecommendationStatus;
use App\Enums\CompetencyResult;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\AssessmentResults\Models\AssessmentResultDetail;

class ResultCompletenessService
{
    /**
     * @return array{
     *     ready: bool,
     *     total: int,
     *     assessed: int,
     *     competent: int,
     *     not_yet_competent: int,
     *     not_assessed: int,
     *     percentage: int,
     *     missing_justification: list<string>,
     *     recommendation_decided: bool,
     *     has_summary: bool,
     *     has_recommendation_notes: bool,
     *     reasons: list<string>
     * }
     */
    /**
     * @param  bool  $includeHeader  Sertakan validasi ringkasan/rekomendasi yang
     *                               sudah tersimpan. Saat pengajuan, nilai-nilai
     *                               tersebut berasal dari payload request sehingga
     *                               cukup divalidasi oleh FormRequest.
     */
    public function evaluate(AssessmentResult $result, bool $includeHeader = true): array
    {
        $result->loadMissing(['details.performanceCriterion', 'details.unit']);

        $details = $result->details;
        $total = $details->count();
        $competent = $details->filter(fn (AssessmentResultDetail $detail): bool => $detail->result === CompetencyResult::Competent)->count();
        $notYet = $details->filter(fn (AssessmentResultDetail $detail): bool => $detail->result === CompetencyResult::NotYetCompetent)->count();
        $assessed = $competent + $notYet;
        $notAssessed = $total - $assessed;

        $missingJustification = $details
            ->filter(fn (AssessmentResultDetail $detail): bool => $detail->result->isAssessed() && blank($detail->justification))
            ->map(fn (AssessmentResultDetail $detail): string => $detail->performanceCriterion?->code ?? ('#'.$detail->getKey()))
            ->values()
            ->all();

        $recommendationDecided = $result->assessor_recommendation !== null
            && $result->assessor_recommendation !== AssessorRecommendationStatus::Pending;
        $hasSummary = filled($result->summary);
        $hasRecommendationNotes = filled($result->recommendation_notes);

        $reasons = [];

        if ($total === 0) {
            $reasons[] = 'Belum ada KUK pada skema yang dapat dinilai.';
        }

        if ($notAssessed > 0) {
            $reasons[] = "Masih ada {$notAssessed} KUK yang belum dinilai.";
        }

        if ($missingJustification !== []) {
            $reasons[] = 'Justifikasi wajib diisi untuk KUK yang sudah dinilai: '.implode(', ', $missingJustification).'.';
        }

        if ($includeHeader && ! $hasSummary) {
            $reasons[] = 'Ringkasan hasil asesmen wajib diisi.';
        }

        if ($includeHeader && ! $recommendationDecided) {
            $reasons[] = 'Rekomendasi asesor wajib ditetapkan.';
        }

        if ($includeHeader && ! $hasRecommendationNotes) {
            $reasons[] = 'Justifikasi profesional asesor wajib diisi.';
        }

        $percentage = $total > 0 ? (int) round(($assessed / $total) * 100) : 0;

        return [
            'ready' => $reasons === [],
            'total' => $total,
            'assessed' => $assessed,
            'competent' => $competent,
            'not_yet_competent' => $notYet,
            'not_assessed' => $notAssessed,
            'percentage' => $percentage,
            'missing_justification' => $missingJustification,
            'recommendation_decided' => $recommendationDecided,
            'has_summary' => $hasSummary,
            'has_recommendation_notes' => $hasRecommendationNotes,
            'reasons' => $reasons,
        ];
    }
}
