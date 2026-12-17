<?php

namespace App\Modules\CertificationDecisions\Services;

use App\Enums\Apl02Status;
use App\Enums\AssessmentResultStatus;
use App\Enums\AssessmentStatus;
use App\Enums\AssessorRecommendationStatus;
use App\Enums\AssessorStatus;
use App\Enums\CertificationDecisionStatus;
use App\Enums\CompetencyResult;
use App\Enums\DecisionEligibilityStatus;
use App\Enums\DocumentStatus;
use App\Enums\FormStatus;
use App\Enums\RegistrationStatus;
use App\Enums\SchemeStatus;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\Registration\Models\Registration;
use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Support\Collection;

/**
 * Pemeriksaan kelayakan sebelum keputusan sertifikasi dapat dibuat.
 *
 * Modul ini hanya memeriksa prasyarat administratif dan proses. Hasil asesmen
 * K/BK dan rekomendasi asesor tetap terpisah dari keputusan; kelayakan tidak
 * pernah membuat keputusan secara otomatis. Terdapat 13 pemeriksaan yang
 * seluruhnya harus berstatus Valid agar draf keputusan dapat dibuat.
 */
class DecisionEligibilityService
{
    public const TOTAL_CHECKS = 13;

    /**
     * @return array{
     *     eligible: bool,
     *     passed: int,
     *     total: int,
     *     checks: list<array{key: string, label: string, status: DecisionEligibilityStatus, message: string}>,
     *     reasons: list<string>
     * }
     */
    public function forResult(AssessmentResult $result, ?int $excludeDecisionId = null): array
    {
        $result->loadMissing(['registration', 'execution']);
        $registration = $result->registration;

        if (! $registration instanceof Registration) {
            return $this->incomplete('Pendaftaran untuk hasil asesmen tidak ditemukan.');
        }

        return $this->evaluate($registration, $result->execution, $result, $excludeDecisionId);
    }

    /**
     * @return array{
     *     eligible: bool,
     *     passed: int,
     *     total: int,
     *     checks: list<array{key: string, label: string, status: DecisionEligibilityStatus, message: string}>,
     *     reasons: list<string>
     * }
     */
    public function forDecision(CertificationDecision $decision, ?int $excludeDecisionId = null): array
    {
        $decision->loadMissing(['registration', 'assessmentResult', 'assessmentExecution']);
        $registration = $decision->registration;

        if (! $registration instanceof Registration) {
            return $this->incomplete('Pendaftaran untuk keputusan tidak ditemukan.');
        }

        return $this->evaluate(
            $registration,
            $decision->assessmentExecution,
            $decision->assessmentResult,
            $excludeDecisionId ?? $decision->getKey(),
            $decision,
        );
    }

    /**
     * @return array{
     *     eligible: bool,
     *     passed: int,
     *     total: int,
     *     checks: list<array{key: string, label: string, status: DecisionEligibilityStatus, message: string}>,
     *     reasons: list<string>
     * }
     */
    public function evaluate(
        Registration $registration,
        ?Assessment $execution = null,
        ?AssessmentResult $result = null,
        ?int $excludeDecisionId = null,
        ?CertificationDecision $currentDecision = null,
    ): array {
        $registration->loadMissing([
            'applicant',
            'scheme',
            'schemeVersion',
            'apl01Form',
            'apl02Form',
        ]);

        $checks = [];

        // 1. Pendaftaran terverifikasi.
        $checks[] = $this->check(
            'registration_verified',
            'Pendaftaran terverifikasi',
            $registration->status === RegistrationStatus::Verified,
            'Pendaftaran asesi belum berstatus terverifikasi.',
            DecisionEligibilityStatus::Invalid,
        );

        // 2. Skema dan versi skema valid serta berlaku.
        $scheme = $registration->scheme;
        $version = $registration->schemeVersion;
        $today = now()->toDateString();
        $schemeValid = $scheme !== null
            && $scheme->is_active
            && $scheme->status === SchemeStatus::Active
            && $version !== null
            && (int) $version->scheme_id === (int) $scheme->getKey()
            && (bool) $version->is_current
            && ($version->effective_from === null || $version->effective_from->toDateString() <= $today)
            && ($version->effective_until === null || $version->effective_until->toDateString() >= $today);
        $checks[] = $this->check(
            'scheme_version_valid',
            'Skema dan versi berlaku',
            $schemeValid,
            'Skema atau versi skema tidak aktif, tidak berlaku, atau tidak sesuai pendaftaran.',
            DecisionEligibilityStatus::Invalid,
        );

        // 3. Profil asesi lengkap.
        $applicant = $registration->applicant;
        $profileComplete = $applicant !== null && $applicant->isProfileComplete();
        $checks[] = $this->check(
            'applicant_profile_complete',
            'Profil asesi lengkap',
            $profileComplete,
            $applicant === null
                ? 'Data asesi tidak ditemukan.'
                : 'Profil asesi belum lengkap: '.implode(', ', $applicant->missingProfileFields()).'.',
            DecisionEligibilityStatus::Incomplete,
        );

        // 4. APL-01 terverifikasi.
        $apl01 = $registration->apl01Form;
        $checks[] = $this->check(
            'apl01_verified',
            'APL-01 terverifikasi',
            $apl01 !== null && $apl01->status instanceof FormStatus && $apl01->status->isVerified(),
            'APL-01 belum tersedia atau belum terverifikasi.',
            DecisionEligibilityStatus::Incomplete,
        );

        // 5. APL-02 diterima secara administratif.
        $apl02 = $registration->apl02Form;
        $checks[] = $this->check(
            'apl02_accepted',
            'APL-02 diterima administratif',
            $apl02 !== null && $apl02->status === Apl02Status::Accepted,
            'APL-02 belum tersedia atau belum diterima secara administratif.',
            DecisionEligibilityStatus::Incomplete,
        );

        // 6. Dokumen aktif tersedia dan seluruh verifikasi terakhir Valid.
        $documents = $registration->documents()
            ->where('is_current', true)
            ->with('latestVerification')
            ->get();
        $invalidDocuments = $documents->filter(
            fn ($document): bool => $document->latestVerification?->status !== DocumentStatus::Valid
        );
        $documentsValid = $documents->isNotEmpty() && $invalidDocuments->isEmpty();
        $checks[] = $this->check(
            'documents_valid',
            'Dokumen aktif dan verifikasi valid',
            $documentsValid,
            $documents->isEmpty()
                ? 'Belum ada dokumen APL-01 aktif pada pendaftaran.'
                : 'Masih ada dokumen aktif yang belum terverifikasi Valid.',
            DecisionEligibilityStatus::Incomplete,
        );

        // 7. Pelaksanaan asesmen selesai/ditutup.
        if (! $execution instanceof Assessment) {
            $execution = $registration->assessments()->orderByDesc('id')->first();
        }

        if (! $result instanceof AssessmentResult && $execution instanceof Assessment) {
            $result = $execution->resultRecord;
        }

        $executionCompleted = $execution !== null
            && in_array($execution->status, [AssessmentStatus::Completed, AssessmentStatus::Closed], true);
        $checks[] = $this->check(
            'execution_completed',
            'Pelaksanaan asesmen selesai',
            $executionCompleted,
            'Pelaksanaan asesmen belum selesai atau belum ditutup.',
            DecisionEligibilityStatus::Incomplete,
        );

        // 8. Laporan hasil asesmen tersedia.
        $resultExists = $result !== null;
        $checks[] = $this->check(
            'result_exists',
            'Laporan hasil asesmen tersedia',
            $resultExists,
            'Laporan hasil asesmen K/BK belum tersedia.',
            DecisionEligibilityStatus::Incomplete,
        );

        // 9. Laporan hasil telah diajukan/direview.
        $resultSubmitted = $resultExists && in_array($result->result_status, [
            AssessmentResultStatus::Submitted,
            AssessmentResultStatus::Resubmitted,
            AssessmentResultStatus::UnderReview,
            AssessmentResultStatus::Reviewed,
            AssessmentResultStatus::Closed,
        ], true);
        $checks[] = $this->check(
            'result_submitted_reviewed',
            'Hasil asesmen diajukan/direview',
            $resultSubmitted,
            'Laporan hasil asesmen belum diajukan atau belum direview.',
            DecisionEligibilityStatus::Incomplete,
        );

        // 10. Rekomendasi asesor lengkap (K/BK) terpisah dari keputusan.
        $recommendationComplete = $resultExists
            && in_array($result->assessor_recommendation, [
                AssessorRecommendationStatus::Competent,
                AssessorRecommendationStatus::NotYetCompetent,
            ], true)
            && filled($result->summary)
            && filled($result->recommendation_notes);
        $checks[] = $this->check(
            'recommendation_complete',
            'Rekomendasi asesor lengkap',
            $recommendationComplete,
            'Rekomendasi asesor K/BK beserta ringkasan dan justifikasi profesional belum lengkap.',
            DecisionEligibilityStatus::Incomplete,
        );

        // 11. Seluruh KUK dinilai dengan justifikasi dan memiliki bukti terkait.
        $details = $resultExists
            ? $result->details()->with(['performanceCriterion', 'evidences'])->get()
            : new Collection;
        $missingJustification = [];
        $unassessed = [];
        $hasEvidence = false;

        foreach ($details as $detail) {
            if (! in_array($detail->result, [CompetencyResult::Competent, CompetencyResult::NotYetCompetent], true)) {
                $unassessed[] = $detail->performanceCriterion?->code ?? ('#'.$detail->getKey());

                continue;
            }

            if (mb_strlen(trim((string) $detail->justification)) < 10) {
                $missingJustification[] = $detail->performanceCriterion?->code ?? ('#'.$detail->getKey());
            }

            if ($detail->evidences->isNotEmpty()) {
                $hasEvidence = true;
            }
        }

        $detailsReady = $details->isNotEmpty() && $unassessed === [] && $missingJustification === [] && $hasEvidence;
        $detailReasons = [];
        if ($details->isEmpty()) {
            $detailReasons[] = 'Belum ada rincian KUK pada laporan hasil asesmen.';
        }
        if ($unassessed !== []) {
            $detailReasons[] = 'KUK belum dinilai: '.implode(', ', $unassessed).'.';
        }
        if ($missingJustification !== []) {
            $detailReasons[] = 'Justifikasi belum lengkap untuk KUK: '.implode(', ', $missingJustification).'.';
        }
        if (! $hasEvidence) {
            $detailReasons[] = 'Belum ada bukti asesmen yang dikaitkan dengan penilaian KUK.';
        }
        $checks[] = $this->check(
            'details_complete_evidence',
            'Seluruh KUK dinilai dengan justifikasi dan bukti',
            $detailsReady,
            implode(' ', $detailReasons),
            DecisionEligibilityStatus::Incomplete,
        );

        // 12. Asesor aktif dengan kewenangan skema yang masih berlaku.
        $assessorAuthorized = false;
        $assessorIds = collect();

        if ($execution instanceof Assessment) {
            $assessorIds = collect([$execution->lead_assessor_id, $execution->assessor_id])
                ->merge($execution->executionAssessors()->pluck('assessor_id'))
                ->filter()
                ->unique()
                ->values();

            if ($execution->assessment_schedule_id) {
                $assessorIds = $assessorIds
                    ->merge(
                        $execution->schedule?->scheduleAssessors()->pluck('assessor_id') ?? collect()
                    )
                    ->filter()
                    ->unique()
                    ->values();
            }
        }

        if ($assessorIds->isNotEmpty() && $scheme !== null) {
            $assessorAuthorized = Assessor::query()
                ->whereIn('id', $assessorIds->all())
                ->where('status', AssessorStatus::Active->value)
                ->where('is_active', true)
                ->whereHas('assessorSchemes', function ($query) use ($scheme, $today): void {
                    $query->where('scheme_id', $scheme->getKey())
                        ->where('is_active', true)
                        ->where(function ($inner) use ($today): void {
                            $inner->whereNull('expires_at')->orWhereDate('expires_at', '>=', $today);
                        });
                })
                ->exists();
        }

        $checks[] = $this->check(
            'assessor_authorized',
            'Asesor aktif berwenang pada skema',
            $assessorAuthorized,
            'Tidak ditemukan asesor aktif dengan kewenangan skema yang masih berlaku pada pelaksanaan ini.',
            DecisionEligibilityStatus::Invalid,
        );

        // 13. Tidak ada keputusan aktif lain yang berkonflik untuk pendaftaran ini.
        $conflictQuery = CertificationDecision::query()
            ->where('registration_id', $registration->getKey())
            ->where('is_current', true)
            ->where('decision_status', '!=', CertificationDecisionStatus::Cancelled->value);

        if ($excludeDecisionId) {
            $conflictQuery->whereKeyNot($excludeDecisionId);
        }

        $conflicting = $conflictQuery->first();
        $checks[] = $this->check(
            'no_conflicting_current_decision',
            'Tidak ada keputusan aktif lain',
            $conflicting === null,
            $conflicting
                ? 'Sudah ada keputusan sertifikasi aktif lain untuk pendaftaran ini (versi '.$conflicting->version_number.').'
                : '',
            DecisionEligibilityStatus::Invalid,
        );

        $reasons = collect($checks)
            ->filter(fn (array $item): bool => $item['status'] !== DecisionEligibilityStatus::Valid)
            ->map(fn (array $item): string => $item['message'])
            ->values()
            ->all();

        $passed = collect($checks)
            ->filter(fn (array $item): bool => $item['status'] === DecisionEligibilityStatus::Valid)
            ->count();

        return [
            'eligible' => $reasons === [],
            'passed' => $passed,
            'total' => count($checks),
            'checks' => $checks,
            'reasons' => $reasons,
        ];
    }

    /**
     * @return array{
     *     eligible: bool,
     *     passed: int,
     *     total: int,
     *     checks: list<array{key: string, label: string, status: DecisionEligibilityStatus, message: string}>,
     *     reasons: list<string>
     * }
     */
    private function incomplete(string $message): array
    {
        return [
            'eligible' => false,
            'passed' => 0,
            'total' => self::TOTAL_CHECKS,
            'checks' => [],
            'reasons' => [$message],
        ];
    }

    /**
     * @return array{key: string, label: string, status: DecisionEligibilityStatus, message: string}
     */
    private function check(
        string $key,
        string $label,
        bool $passes,
        string $failMessage,
        DecisionEligibilityStatus $failStatus,
    ): array {
        return [
            'key' => $key,
            'label' => $label,
            'status' => $passes ? DecisionEligibilityStatus::Valid : $failStatus,
            'message' => $passes ? 'Sesuai.' : $failMessage,
        ];
    }
}
