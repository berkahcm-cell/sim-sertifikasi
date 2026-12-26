<?php

namespace App\Modules\CertificationAdministration\Services;

use App\Models\User;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Support\DocumentType;
use App\Modules\CertificationAdministration\Support\TemplateType;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use Illuminate\Http\Request;

final class AssignmentLetterService
{
    public function __construct(
        private readonly DocumentRegistryService $registry,
        private readonly AssessmentAdminScopeService $scope,
    ) {}

    public function ensureDocument(User $actor, ScheduleAssessor $assignment): AssessmentAdminDocument
    {
        $assignment->loadMissing(['schedule.scheme', 'schedule.tuk', 'schedule.mitra', 'assessor.user']);
        $schedule = $assignment->schedule;

        return $this->registry->ensureDraft(DocumentType::AssignmentLetter, 'assignment_letter:'.$assignment->getKey(), [
            'title' => 'Surat Tugas Asesor - '.($assignment->assessor?->user?->name ?? $assignment->assessor?->name ?? '-'),
            'assessment_schedule_id' => $schedule?->getKey(),
            'assessor_id' => $assignment->assessor_id,
            'tuk_id' => $schedule?->tuk_id,
            'scheme_id' => $schedule?->scheme_id,
            'source_type' => ScheduleAssessor::class,
            'source_id' => $assignment->getKey(),
            'metadata' => [
                'assignment_number' => $assignment->assignment_number,
                'schedule_number' => $schedule?->schedule_number,
                'mitra_id' => $schedule?->mitra_id,
                'internal_label' => config('sim_serti.assessment_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO'),
            ],
        ], $actor);
    }

    /** @return array<string, mixed> */
    public function presentData(ScheduleAssessor $assignment, AssessmentAdminDocument $document): array
    {
        $assignment->loadMissing(['schedule.scheme', 'schedule.schemeVersion', 'schedule.tuk', 'schedule.mitra', 'assessor.user']);
        $schedule = $assignment->schedule;
        $assessorName = $assignment->assessor?->user?->name ?? $assignment->assessor?->name ?? '-';

        $blocks = [
            ['type' => 'kv', 'title' => 'Data Penugasan', 'rows' => [
                'Nomor Surat Tugas' => $document->document_number ?: 'DRAFT - belum bernomor',
                'Nomor Penugasan' => $assignment->assignment_number ?: '-',
                'Nama Asesor' => $assessorName,
                'No Registrasi Asesor' => $assignment->assessor?->registration_number ?? '-',
                'Peran' => $assignment->roleLabel(),
                'Status Penugasan' => $assignment->status?->label() ?? '-',
                'Tanggal Penugasan' => $assignment->assigned_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-',
                'Jadwal Asesmen' => ($schedule?->schedule_number ?: '-').' - '.($schedule?->title ?: '-'),
                'Tanggal Asesmen' => $schedule?->assessment_date?->format('d-m-Y') ?? '-',
                'Waktu' => trim(($schedule?->start_time ?: '-').' s.d. '.($schedule?->end_time ?: '-')),
                'TUK' => $schedule?->tuk?->name ?? $schedule?->tuk_name_snapshot ?? '-',
                'Alamat TUK' => $schedule?->tuk?->address ?? $schedule?->tuk_address_snapshot ?? '-',
                'Skema' => ($schedule?->scheme?->name ?? $schedule?->scheme_name_snapshot ?? '-').' (versi '.($schedule?->schemeVersion?->version ?? $schedule?->scheme_version_snapshot ?? '-').')',
                'Mitra' => $schedule?->mitra?->name ?? '-',
            ]],
            ['type' => 'text', 'text' => 'Surat tugas ini diterbitkan secara internal oleh LSP Komsindo untuk penugasan asesor pada jadwal asesmen di atas. Penugasan hanya berlaku untuk status penugasan yang valid (diterima/dikonfirmasi/selesai) dan bukan pengganti surat tugas resmi BNSP.'],
        ];

        $signers = [
            ['label' => 'Pemberi Tugas (Admin LSP)', 'name' => '................................', 'title' => 'LSP Komsindo'],
            ['label' => 'Penerima Tugas (Asesor)', 'name' => $assessorName, 'title' => $assignment->assessor?->registration_number ?? ''],
        ];

        return [
            'document' => $document,
            'title' => 'SURAT TUGAS ASESOR',
            'subtitle' => 'Administrasi Penugasan Asesor',
            'template_type' => TemplateType::AssignmentLetter,
            'blocks' => $blocks,
            'signers' => $signers,
            'filename' => 'surat-tugas-'.($assignment->assignment_number ?: $assignment->getKey()).'.pdf',
            'backUrl' => route('admin.assessment-admin.assignment-letters.index'),
        ];
    }

    public function recordPrint(AssessmentAdminDocument $document, User $actor, Request $request, string $format): AssessmentAdminDocument
    {
        return $this->registry->recordPrint($document, $actor, $request, $format);
    }
}
