<?php

namespace App\Modules\CertificationAdministration\Services;

use App\Models\User;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionInstrument;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Support\DocumentType;
use App\Modules\CertificationAdministration\Support\TemplateType;
use Illuminate\Http\Request;

final class AssessmentFormService
{
    /**
     * Katalog 11 jenis formulir pelaksanaan yang dipetakan dari snapshot
     * instrumen Sprint 17. Jenis lain tetap ditampilkan dengan label snapshot.
     *
     * @var array<string, string>
     */
    public const FORM_TYPES = [
        'mapa_01' => 'MAPA 01 - Peta Kompetensi',
        'mapa_02' => 'MAPA 02 - Rencana Asesmen',
        'observation' => 'Formulir Observasi',
        'interview' => 'Formulir Wawancara',
        'demonstration' => 'Formulir Demonstrasi',
        'written_test' => 'Formulir Tes Tertulis',
        'practical_test' => 'Formulir Tes Praktik',
        'portfolio' => 'Formulir Portofolio',
        'product_review' => 'Formulir Pemeriksaan Produk',
        'case_study' => 'Formulir Studi Kasus',
        'other' => 'Formulir Lainnya',
    ];

    public function __construct(
        private readonly DocumentRegistryService $registry,
        private readonly AssessmentAdminScopeService $scope,
    ) {}

    /** @return array<string, string> */
    public function formTypes(): array
    {
        return self::FORM_TYPES;
    }

    public function ensureDocument(User $actor, AssessmentExecutionInstrument $item): AssessmentAdminDocument
    {
        $item->loadMissing(['execution.registration', 'execution.schedule', 'execution.applicant', 'execution.scheme', 'execution.schemeVersion', 'instrument']);
        $execution = $item->execution;
        $snapshot = (array) $item->instrument_snapshot;

        return $this->registry->ensureDraft(DocumentType::Forms, 'forms:assessment:'.$execution?->getKey().':instrument:'.$item->getKey(), [
            'title' => 'Formulir Pelaksanaan - '.($snapshot['title'] ?? $snapshot['code'] ?? $item->getKey()),
            'assessment_schedule_id' => $execution?->assessment_schedule_id,
            'registration_id' => $execution?->registration_id,
            'applicant_id' => $execution?->applicant_id,
            'tuk_id' => $execution?->schedule?->tuk_id,
            'scheme_id' => $execution?->scheme_id,
            'assessor_id' => $execution?->assessor_id,
            'source_type' => AssessmentExecutionInstrument::class,
            'source_id' => $item->getKey(),
            'metadata' => [
                'execution_number' => $execution?->execution_number,
                'instrument_id' => $item->assessment_instrument_id,
                'instrument_version' => $snapshot['version'] ?? $item->instrument_version,
                'instrument_type' => $snapshot['type'] ?? null,
                'unit' => $snapshot['unit']['title'] ?? null,
                'element' => $snapshot['element']['title'] ?? null,
                'internal_label' => config('sim_serti.assessment_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO'),
            ],
        ], $actor);
    }

    /** @return array<string, mixed> */
    public function presentData(AssessmentExecutionInstrument $item, AssessmentAdminDocument $document): array
    {
        $item->loadMissing(['execution.registration', 'execution.schedule', 'execution.applicant', 'execution.scheme', 'execution.schemeVersion', 'execution.assessor.user', 'responses']);
        $execution = $item->execution;
        $snapshot = (array) $item->instrument_snapshot;
        $responses = $item->responses->keyBy('assessment_instrument_item_id');
        $type = (string) ($snapshot['type'] ?? 'other');
        $typeLabel = self::FORM_TYPES[$type] ?? ($snapshot['type_label'] ?? ucfirst($type));

        $blocks = [
            ['type' => 'kv', 'title' => 'Identitas Formulir dan Pelaksanaan', 'rows' => [
                'Jenis Formulir' => $typeLabel,
                'Kode Instrumen' => $snapshot['code'] ?? '-',
                'Judul Instrumen' => $snapshot['title'] ?? '-',
                'Versi Instrumen' => $snapshot['version'] ?? $item->instrument_version,
                'Nomor Pelaksanaan' => $execution?->execution_number ?? '-',
                'Nomor Pendaftaran' => $execution?->registration?->registration_number ?? '-',
                'Nama Asesi' => $execution?->applicant?->name ?? $execution?->registration?->applicant?->name ?? '-',
                'Skema' => ($execution?->scheme?->name ?? '-').' (versi '.($execution?->schemeVersion?->version ?? '-').')',
                'Jadwal' => ($execution?->schedule?->schedule_number ?? '-').' - '.($execution?->schedule?->assessment_date?->format('d-m-Y') ?? '-'),
                'Asesor' => $execution?->assessor?->user?->name ?? $execution?->assessor?->name ?? '-',
                'Unit Kompetensi' => trim(($snapshot['unit']['code'] ?? '').' '.($snapshot['unit']['title'] ?? '')) ?: '-',
                'Elemen' => trim(($snapshot['element']['code'] ?? '').' '.($snapshot['element']['title'] ?? '')) ?: '-',
                'Metode' => $snapshot['method'] ?? '-',
                'Status Pengisian' => $item->isComplete() ? 'Lengkap' : 'Belum lengkap',
            ]],
        ];

        if (! empty($snapshot['instructions'])) {
            $blocks[] = ['type' => 'text', 'text' => 'Petunjuk: '.$snapshot['instructions']];
        }
        if (! empty($snapshot['description'])) {
            $blocks[] = ['type' => 'text', 'text' => (string) $snapshot['description']];
        }

        $sections = (array) ($snapshot['sections'] ?? []);
        if ($sections === []) {
            $blocks[] = ['type' => 'text', 'text' => 'Snapshot instrumen belum memiliki bagian/butir pertanyaan.'];
        }

        foreach ($sections as $index => $section) {
            $rows = [];
            foreach ((array) ($section['items'] ?? []) as $itemIndex => $question) {
                $response = $responses->get($question['id'] ?? null);
                $value = $response?->response_value;
                $answer = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) ($value ?? '');
                if ($answer === '' && $response?->notes) {
                    $answer = $response->notes;
                }
                $rows[] = [
                    $question['item_code'] ?? ('Q'.($itemIndex + 1)),
                    $question['question'] ?? '-',
                    ($question['response_type'] ?? 'text'),
                    $question['is_required'] ?? true ? 'Wajib' : 'Opsional',
                    $answer !== '' ? $answer : 'Belum diisi',
                ];
            }
            $blocks[] = [
                'type' => 'table',
                'title' => 'Bagian '.($index + 1).': '.($section['title'] ?? '-'),
                'headers' => ['Kode', 'Pertanyaan / Tugas', 'Tipe Respons', 'Kewajiban', 'Jawaban / Catatan'],
                'rows' => $rows,
            ];
        }

        $blocks[] = ['type' => 'text', 'text' => 'Formulir ini dihasilkan dari snapshot instrumen pelaksanaan Sprint 17 dan terikat pada pendaftaran, asesi, skema/versi, jadwal, asesor, serta unit kompetensi terkait.'];

        return [
            'document' => $document,
            'title' => strtoupper($typeLabel),
            'subtitle' => 'Formulir Pelaksanaan Asesmen',
            'template_type' => TemplateType::AssessmentForm,
            'blocks' => $blocks,
            'signers' => [
                ['label' => 'Asesor', 'name' => $execution?->assessor?->user?->name ?? $execution?->assessor?->name ?? '................................', 'title' => ''],
                ['label' => 'Asesi', 'name' => $execution?->applicant?->name ?? '................................', 'title' => ''],
            ],
            'filename' => 'formulir-'.$type.'-'.($execution?->execution_number ?: $execution?->getKey()).'.pdf',
            'backUrl' => route('admin.assessment-admin.forms.index'),
        ];
    }

    public function recordPrint(AssessmentAdminDocument $document, User $actor, Request $request, string $format): AssessmentAdminDocument
    {
        return $this->registry->recordPrint($document, $actor, $request, $format);
    }
}
