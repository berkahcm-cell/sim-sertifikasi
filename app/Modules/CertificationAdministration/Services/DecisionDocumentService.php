<?php

namespace App\Modules\CertificationAdministration\Services;

use App\Enums\CertificationDecisionStatus;
use App\Models\User;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Support\DocumentType;
use App\Modules\CertificationAdministration\Support\TemplateType;
use Illuminate\Http\Request;

final class DecisionDocumentService
{
    public function __construct(
        private readonly DocumentRegistryService $registry,
        private readonly AssessmentAdminScopeService $scope,
    ) {}

    public function isPrintable(CertificationDecision $decision): bool
    {
        return (bool) $decision->is_current
            && in_array($decision->decision_status, [
                CertificationDecisionStatus::Competent,
                CertificationDecisionStatus::NotYetCompetent,
            ], true)
            && $decision->decided_at !== null
            && $decision->decided_by !== null;
    }

    public function assertPrintable(CertificationDecision $decision): void
    {
        abort_unless($this->isPrintable($decision), 422, 'Keputusan sertifikasi hanya dapat dicetak setelah final dan diratifikasi (kompeten/belum kompeten) sebagai versi berlaku.');
    }

    public function ensureDocument(User $actor, CertificationDecision $decision): AssessmentAdminDocument
    {
        $decision->loadMissing(['assessmentExecution.schedule', 'scheme', 'tuk', 'mitra']);

        return $this->registry->ensureDraft(DocumentType::Decisions, 'decisions:decision:'.$decision->getKey(), [
            'title' => 'Keputusan Sertifikasi - '.($decision->decision_number ?? $decision->getKey()),
            'assessment_schedule_id' => $decision->assessmentExecution?->assessment_schedule_id,
            'registration_id' => $decision->registration_id,
            'applicant_id' => $decision->applicant_id,
            'tuk_id' => $decision->tuk_id,
            'scheme_id' => $decision->scheme_id,
            'assessor_id' => null,
            'source_type' => CertificationDecision::class,
            'source_id' => $decision->getKey(),
            'metadata' => [
                'decision_number' => $decision->decision_number,
                'decision_status' => $decision->decision_status?->value,
                'version_number' => $decision->version_number,
                'mitra_id' => $decision->mitra_id,
                'internal_label' => config('sim_serti.assessment_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO'),
            ],
        ], $actor);
    }

    /** @return array<string, mixed> */
    public function presentData(CertificationDecision $decision, AssessmentAdminDocument $document): array
    {
        $this->assertPrintable($decision);

        $decision->loadMissing(['registration.applicant', 'applicant', 'scheme', 'schemeVersion', 'tuk', 'mitra', 'decider', 'assessmentExecution.schedule', 'assessmentResult']);

        $applicant = $decision->applicant ?? $decision->registration?->applicant;
        $result = $decision->assessmentResult;

        $blocks = [
            ['type' => 'kv', 'title' => 'Identitas Keputusan Sertifikasi', 'rows' => [
                'Nomor Keputusan' => $decision->decision_number ?: '-',
                'Nomor Registri Dokumen' => $document->document_number ?: 'DRAFT - belum bernomor',
                'Nomor Pendaftaran' => $decision->registration?->registration_number ?? '-',
                'Nama Asesi' => $applicant?->name ?? '-',
                'Skema' => ($decision->scheme?->name ?? '-').' (versi '.($decision->schemeVersion?->version ?? '-').')',
                'TUK' => $decision->tuk?->name ?? '-',
                'Mitra' => $decision->mitra?->name ?? '-',
                'Jadwal' => ($decision->assessmentExecution?->schedule?->schedule_number ?? '-').' / '.($decision->assessmentExecution?->schedule?->assessment_date?->format('d-m-Y') ?? '-'),
                'Status Keputusan' => $decision->decision_status?->label() ?? '-',
                'Rekomendasi Asesor' => $decision->assessor_recommendation?->label() ?? $result?->assessor_recommendation?->label() ?? '-',
                'Ditetapkan Oleh' => $decision->decided_by_name ?: ($decision->decider?->name ?? '-'),
                'Ditetapkan Pada' => $decision->decided_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-',
                'Berlaku Efektif' => $decision->effective_date?->format('d-m-Y') ?? '-',
                'Berlaku Sampai' => $decision->expiry_date?->format('d-m-Y') ?? '-',
                'Versi Keputusan' => (string) $decision->version_number,
            ]],
            ['type' => 'kv', 'title' => 'Dasar dan Alasan Keputusan', 'rows' => [
                'Alasan Keputusan' => $decision->decision_reason ?: '-',
                'Catatan Keputusan' => $decision->decision_notes ?: '-',
            ]],
            ['type' => 'text', 'text' => 'Keputusan sertifikasi ini telah final dan diratifikasi pada versi berlaku. Keputusan bukan sertifikat; penerbitan sertifikat dilakukan melalui modul sertifikat terpisah. Dokumen ini adalah dokumen internal LSP Komsindo dan bukan dokumen resmi BNSP.'],
        ];

        return [
            'document' => $document,
            'title' => 'KEPUTUSAN SERTIFIKASI',
            'subtitle' => 'Keputusan Final dan Diratifikasi - Versi Berlaku',
            'template_type' => TemplateType::CertificationDecision,
            'blocks' => $blocks,
            'signers' => [
                ['label' => 'Pengambil Keputusan', 'name' => $decision->decided_by_name ?: ($decision->decider?->name ?? '................................'), 'title' => ''],
                ['label' => 'Pihak Independen / Saksi', 'name' => '................................', 'title' => ''],
            ],
            'filename' => 'keputusan-sertifikasi-'.($decision->decision_number ?: $decision->getKey()).'.pdf',
            'backUrl' => route('admin.assessment-admin.decisions.index'),
        ];
    }

    public function recordPrint(AssessmentAdminDocument $document, User $actor, Request $request, string $format): AssessmentAdminDocument
    {
        return $this->registry->recordPrint($document, $actor, $request, $format);
    }
}
