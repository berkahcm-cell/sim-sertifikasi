<?php

namespace App\Modules\CertificationAdministration\Services;

use App\Models\User;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Support\DocumentType;
use App\Modules\CertificationAdministration\Support\TemplateType;
use Illuminate\Http\Request;

final class ResultDocumentService
{
    public function __construct(
        private readonly DocumentRegistryService $registry,
        private readonly AssessmentAdminScopeService $scope,
    ) {}

    public function ensureDocument(User $actor, AssessmentResult $result): AssessmentAdminDocument
    {
        $result->loadMissing(['execution.schedule', 'registration', 'scheme', 'leadAssessor']);

        return $this->registry->ensureDraft(DocumentType::Results, 'results:result:'.$result->getKey(), [
            'title' => 'Hasil Asesmen - '.($result->result_number ?? $result->getKey()),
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
                'version_number' => $result->version_number,
                'result_status' => $result->result_status?->value,
                'internal_label' => config('sim_serti.assessment_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO'),
            ],
        ], $actor);
    }

    /** @return array<string, mixed> */
    public function presentData(AssessmentResult $result, AssessmentAdminDocument $document): array
    {
        $result->loadMissing([
            'execution.schedule.tuk', 'execution.schedule.mitra', 'execution.applicant',
            'registration.applicant', 'registration.apl02Form', 'scheme', 'schemeVersion',
            'leadAssessor.user', 'details.unit', 'details.element', 'details.performanceCriterion', 'details.evidences.evidence',
        ]);

        $registration = $result->registration;
        $execution = $result->execution;
        $applicant = $registration?->applicant ?? $execution?->applicant;
        $detailsByUnit = $result->details->sortBy([
            fn ($a, $b) => ($a->unit?->sort_order ?? 0) <=> ($b->unit?->sort_order ?? 0),
            fn ($a, $b) => ($a->element?->sort_order ?? 0) <=> ($b->element?->sort_order ?? 0),
            fn ($a, $b) => ($a->performanceCriterion?->sort_order ?? 0) <=> ($b->performanceCriterion?->sort_order ?? 0),
        ])->groupBy('competency_unit_id');

        $detailRows = [];
        foreach ($detailsByUnit as $details) {
            $unit = $details->first()?->unit;
            foreach ($details as $detail) {
                $detailRows[] = [
                    ($unit?->code ?? '-').' '.($unit?->title ?? ''),
                    $detail->performanceCriterion?->code ?? '-',
                    $detail->performanceCriterion?->description ?? $detail->performanceCriterion?->title ?? '-',
                    $detail->result?->shortLabel() ?? $detail->result?->label() ?? '-',
                    $detail->justification ?: '-',
                    $detail->evidence_summary ?: ($detail->assessment_method ?: '-'),
                ];
            }
        }

        $blocks = [
            ['type' => 'kv', 'title' => 'Identitas Hasil Asesmen', 'rows' => [
                'Nomor Laporan Hasil' => $result->result_number ?: '-',
                'Nomor Pelaksanaan' => $execution?->execution_number ?? '-',
                'Nomor Pendaftaran' => $registration?->registration_number ?? '-',
                'Nama Asesi' => $applicant?->name ?? '-',
                'Skema' => ($result->scheme?->name ?? '-').' (versi '.($result->schemeVersion?->version ?? '-').')',
                'Jadwal' => ($execution?->schedule?->schedule_number ?? '-').' / '.($execution?->schedule?->assessment_date?->format('d-m-Y') ?? '-'),
                'TUK' => $execution?->schedule?->tuk?->name ?? '-',
                'Mitra' => $execution?->schedule?->mitra?->name ?? '-',
                'Asesor Penanggung Jawab' => $result->leadAssessor?->user?->name ?? $result->leadAssessor?->name ?? '-',
                'Status Laporan' => $result->result_status?->label() ?? '-',
                'Rekomendasi Asesor' => $result->assessor_recommendation?->label() ?? '-',
                'Versi Laporan' => (string) $result->version_number,
            ]],
            ['type' => 'table', 'title' => 'A. Hasil Penilaian per Kriteria Unjuk Kerja', 'headers' => ['Unit Kompetensi', 'Kode KUK', 'Kriteria Unjuk Kerja', 'Hasil', 'Justifikasi', 'Bukti / Metode'], 'rows' => $detailRows],
            ['type' => 'kv', 'title' => 'B. Ringkasan dan Rekomendasi', 'rows' => [
                'Ringkasan' => $result->summary ?: '-',
                'Catatan Rekomendasi' => $result->recommendation_notes ?: '-',
                'Catatan Khusus' => $result->special_notes ?: '-',
                'Rekomendasi Asesor' => $result->assessor_recommendation?->label() ?? '-',
            ]],
            ['type' => 'text', 'text' => 'Hasil asesmen K/BK pada dokumen ini berasal dari detail hasil asesmen resmi (assessment_result_details), bukan dari penilaian mandiri APL-02. Rekomendasi asesor bukan keputusan sertifikasi final.'],
        ];

        return [
            'document' => $document,
            'title' => 'LAPORAN HASIL ASESMEN',
            'subtitle' => 'Rekap Hasil Asesmen K/BK per Kriteria Unjuk Kerja',
            'template_type' => TemplateType::AssessmentResult,
            'blocks' => $blocks,
            'signers' => [
                ['label' => 'Asesor Penanggung Jawab', 'name' => $result->leadAssessor?->user?->name ?? $result->leadAssessor?->name ?? '................................', 'title' => ''],
                ['label' => 'Pemeriksa Administratif', 'name' => '................................', 'title' => ''],
            ],
            'filename' => 'hasil-asesmen-'.($result->result_number ?: $result->getKey()).'.pdf',
            'backUrl' => route('admin.assessment-admin.results.index'),
        ];
    }

    /**
     * Rekap hasil per jadwal/TUK/skema (tidak pernah mencampur K/BK APL-02).
     *
     * @param  array<string, mixed>  $filters
     */
    public function ensureRecapDocument(User $actor, array $filters): AssessmentAdminDocument
    {
        $key = 'results:recap:'.sha1(json_encode($filters));

        return $this->registry->ensureDraft(DocumentType::Results, $key, [
            'title' => 'Rekap Hasil Asesmen',
            'assessment_schedule_id' => $filters['schedule_id'] ?? null,
            'tuk_id' => $filters['tuk_id'] ?? null,
            'scheme_id' => $filters['scheme_id'] ?? null,
            'source_type' => 'recap',
            'source_id' => null,
            'metadata' => [
                'filters' => $filters,
                'internal_label' => config('sim_serti.assessment_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO'),
            ],
        ], $actor);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function recapRows(User $user, array $filters): array
    {
        $query = $this->scope->dataScope()->assessmentResults($user)
            ->with(['execution.schedule.tuk', 'execution.applicant', 'registration.applicant', 'scheme', 'schemeVersion', 'leadAssessor.user'])
            ->orderByDesc('id');

        if ($user->hasRole('admin_tuk') && $user->tuk_id) {
            $query->whereHas('execution.schedule', fn ($q) => $q->where('tuk_id', $user->tuk_id));
        }

        if (! empty($filters['schedule_id'])) {
            $query->whereHas('execution', fn ($q) => $q->where('assessment_schedule_id', $filters['schedule_id']));
        }
        if (! empty($filters['tuk_id'])) {
            $query->whereHas('execution.schedule', fn ($q) => $q->where('tuk_id', $filters['tuk_id']));
        }
        if (! empty($filters['scheme_id'])) {
            $query->where('scheme_id', $filters['scheme_id']);
        }

        $scheduleFilters = array_filter(
            array_intersect_key($filters, array_flip(['date_from', 'date_to', 'assessor_id'])),
            static fn ($value): bool => $value !== null && $value !== '',
        );
        if ($scheduleFilters !== []) {
            $query->whereHas('execution.schedule', fn ($q) => $this->scope->applyScheduleFilters($q, $scheduleFilters));
        }

        return $query->get()->map(function (AssessmentResult $result): array {
            $execution = $result->execution;
            $registration = $result->registration;

            return [
                'id' => $result->getKey(),
                'result_number' => $result->result_number ?? '-',
                'schedule' => $execution?->schedule?->schedule_number ?? '-',
                'date' => $execution?->schedule?->assessment_date?->format('d-m-Y') ?? '-',
                'tuk' => $execution?->schedule?->tuk?->name ?? '-',
                'scheme' => $result->scheme?->name ?? '-',
                'version' => $result->schemeVersion?->version ?? '-',
                'applicant' => $registration?->applicant?->name ?? $execution?->applicant?->name ?? '-',
                'registration' => $registration?->registration_number ?? '-',
                'result' => $result->assessor_recommendation?->label() ?? $result->result?->label() ?? '-',
                'status' => $result->result_status?->label() ?? '-',
                'assessor' => $result->leadAssessor?->user?->name ?? $result->leadAssessor?->name ?? '-',
                'version_number' => $result->version_number,
            ];
        })->all();
    }

    /** @return array<string, mixed> */
    public function recapPresentData(AssessmentAdminDocument $document, array $rows): array
    {
        $blocks = [[
            'type' => 'table',
            'title' => 'Rekapitulasi Hasil Asesmen K/BK',
            'headers' => ['No', 'Nomor Hasil', 'Jadwal', 'Tanggal', 'TUK', 'Skema', 'Asesi', 'Hasil', 'Status', 'Asesor'],
            'rows' => array_map(fn (array $row, int $i): array => [
                $i + 1,
                $row['result_number'],
                $row['schedule'],
                $row['date'],
                $row['tuk'],
                $row['scheme'].' (v'.$row['version'].')',
                $row['applicant'],
                $row['result'],
                $row['status'],
                $row['assessor'],
            ], $rows, array_keys($rows)),
        ], ['type' => 'text', 'text' => 'Rekap ini hanya memuat hasil asesmen resmi dari pelaksanaan asesmen. Nilai K/BK pada APL-02 (penilaian mandiri asesi) tidak pernah dicampur ke dalam rekap ini.']];

        return [
            'document' => $document,
            'title' => 'REKAPITULASI HASIL ASESMEN',
            'subtitle' => 'Rekap per Jadwal, TUK, dan Skema',
            'template_type' => TemplateType::AssessmentResult,
            'blocks' => $blocks,
            'signers' => [
                ['label' => 'Admin LSP', 'name' => '................................', 'title' => ''],
                ['label' => 'Pemeriksa Administratif', 'name' => '................................', 'title' => ''],
            ],
            'filename' => 'rekap-hasil-asesmen.pdf',
            'backUrl' => route('admin.assessment-admin.results.recap'),
        ];
    }

    public function recordPrint(AssessmentAdminDocument $document, User $actor, Request $request, string $format): AssessmentAdminDocument
    {
        return $this->registry->recordPrint($document, $actor, $request, $format);
    }
}
