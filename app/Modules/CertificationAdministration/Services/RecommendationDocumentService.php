<?php

namespace App\Modules\CertificationAdministration\Services;

use App\Enums\AssessmentResultStatus;
use App\Models\User;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Support\DocumentType;
use App\Modules\CertificationAdministration\Support\TemplateType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class RecommendationDocumentService
{
    /** @var list<string> */
    public const SUBMITTED_STATUSES = [
        'submitted',
        'under_review',
        'resubmitted',
        'reviewed',
        'closed',
    ];

    public function __construct(
        private readonly DocumentRegistryService $registry,
        private readonly AssessmentAdminScopeService $scope,
    ) {}

    public function submittedResults(User $user): Builder
    {
        return $this->scope->dataScope()->assessmentResults($user)
            ->where(function (Builder $query): void {
                $query->whereIn('result_status', self::SUBMITTED_STATUSES)
                    ->orWhereNotNull('submitted_at');
            })
            ->where('result_status', '!=', AssessmentResultStatus::Draft->value)
            ->where('result_status', '!=', AssessmentResultStatus::InProgress->value)
            ->where('result_status', '!=', AssessmentResultStatus::Returned->value);
    }

    public function assertSubmitted(AssessmentResult $result): void
    {
        $status = $result->result_status;

        abort_unless(
            $status !== null
            && in_array($status->value, self::SUBMITTED_STATUSES, true)
            && $result->submitted_at !== null,
            422,
            'Rekomendasi hanya dapat dicetak dari hasil asesmen yang telah diajukan resmi oleh asesor.',
        );
    }

    public function ensureDocument(User $actor, AssessmentResult $result): AssessmentAdminDocument
    {
        $result->loadMissing(['execution.schedule', 'registration', 'scheme', 'leadAssessor']);

        return $this->registry->ensureDraft(DocumentType::Recommendation, 'recommendation:result:'.$result->getKey(), [
            'title' => 'Rekomendasi Asesor - '.($result->result_number ?? $result->getKey()),
            'assessment_schedule_id' => $result->execution?->assessment_schedule_id,
            'registration_id' => $result->registration_id,
            'applicant_id' => $result->registration?->applicant_id,
            'tuk_id' => $result->execution?->schedule?->tuk_id,
            'scheme_id' => $result->scheme_id,
            'assessor_id' => $result->lead_assessor_id,
            'source_type' => AssessmentResult::class,
            'source_id' => $result->getKey(),
            'metadata' => [
                'result_number' => $result->result_number,
                'result_status' => $result->result_status?->value,
                'submitted_at' => $result->submitted_at?->toIso8601String(),
                'internal_label' => config('sim_serti.assessment_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO'),
            ],
        ], $actor);
    }

    /** @return array<string, mixed> */
    public function presentData(AssessmentResult $result, AssessmentAdminDocument $document): array
    {
        $result->loadMissing(['execution.schedule.tuk', 'execution.applicant', 'registration.applicant', 'scheme', 'schemeVersion', 'leadAssessor.user']);

        $applicant = $result->registration?->applicant ?? $result->execution?->applicant;
        $blocks = [
            ['type' => 'kv', 'title' => 'Identitas Rekomendasi Asesor', 'rows' => [
                'Nomor Laporan Hasil' => $result->result_number ?: '-',
                'Nomor Pendaftaran' => $result->registration?->registration_number ?? '-',
                'Nama Asesi' => $applicant?->name ?? '-',
                'Skema' => ($result->scheme?->name ?? '-').' (versi '.($result->schemeVersion?->version ?? '-').')',
                'Jadwal / Tanggal' => ($result->execution?->schedule?->schedule_number ?? '-').' / '.($result->execution?->schedule?->assessment_date?->format('d-m-Y') ?? '-'),
                'TUK' => $result->execution?->schedule?->tuk?->name ?? '-',
                'Asesor' => $result->leadAssessor?->user?->name ?? $result->leadAssessor?->name ?? '-',
                'Status Hasil' => $result->result_status?->label() ?? '-',
                'Diajukan Pada' => $result->submitted_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-',
                'Versi Laporan' => (string) $result->version_number,
            ]],
            ['type' => 'kv', 'title' => 'Rekomendasi Resmi Asesor', 'rows' => [
                'Rekomendasi Asesor' => $result->assessor_recommendation?->label() ?? '-',
                'Ringkasan' => $result->summary ?: '-',
                'Justifikasi Profesional' => $result->recommendation_notes ?: '-',
                'Catatan Khusus' => $result->special_notes ?: '-',
            ]],
            ['type' => 'text', 'text' => 'Rekomendasi asesor hanya diambil dari hasil asesmen yang telah diajukan resmi. Rekomendasi ini bukan keputusan sertifikasi final dan tidak dapat diubah oleh Admin TUK melalui modul administrasi.'],
        ];

        return [
            'document' => $document,
            'title' => 'REKOMENDASI ASESOR',
            'subtitle' => 'Rekomendasi Resmi dari Hasil Asesmen Terajukan',
            'template_type' => TemplateType::AssessorRecommendation,
            'blocks' => $blocks,
            'signers' => [
                ['label' => 'Asesor Penanggung Jawab', 'name' => $result->leadAssessor?->user?->name ?? $result->leadAssessor?->name ?? '................................', 'title' => ''],
                ['label' => 'Saksi Administratif', 'name' => '................................', 'title' => ''],
            ],
            'filename' => 'rekomendasi-asesor-'.($result->result_number ?: $result->getKey()).'.pdf',
            'backUrl' => route('admin.assessment-admin.recommendations.index'),
        ];
    }

    public function recordPrint(AssessmentAdminDocument $document, User $actor, Request $request, string $format): AssessmentAdminDocument
    {
        return $this->registry->recordPrint($document, $actor, $request, $format);
    }
}
