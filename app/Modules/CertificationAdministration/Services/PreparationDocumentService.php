<?php

namespace App\Modules\CertificationAdministration\Services;

use App\Enums\ScheduleApplicantStatus;
use App\Models\User;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionInstrument;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Support\DocumentType;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\AssessmentInstrument;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use Illuminate\Http\Request;

final class PreparationDocumentService
{
    public function __construct(
        private readonly DocumentRegistryService $registry,
        private readonly AssessmentAdminScopeService $scope,
    ) {}

    public function ensureDocument(User $actor, AssessmentSchedule $schedule): AssessmentAdminDocument
    {
        $schedule->loadMissing(['scheme', 'tuk', 'mitra']);

        return $this->registry->ensureDraft(DocumentType::Preparation, 'preparation:schedule:'.$schedule->getKey(), [
            'title' => 'Dokumen Persiapan Asesmen - '.($schedule->schedule_number ?: $schedule->displayTitle()),
            'assessment_schedule_id' => $schedule->getKey(),
            'tuk_id' => $schedule->tuk_id,
            'scheme_id' => $schedule->scheme_id,
            'source_type' => AssessmentSchedule::class,
            'source_id' => $schedule->getKey(),
            'metadata' => [
                'schedule_number' => $schedule->schedule_number,
                'mitra_id' => $schedule->mitra_id,
                'internal_label' => config('sim_serti.assessment_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO'),
            ],
        ], $actor);
    }

    /** @return array<string, mixed> */
    public function presentData(AssessmentSchedule $schedule, AssessmentAdminDocument $document): array
    {
        $schedule->loadMissing(['scheme', 'schemeVersion', 'tuk.mitra', 'mitra', 'creator']);

        $participants = $schedule->scheduleApplicants()
            ->whereIn('status', ScheduleApplicantStatus::occupyingValues())
            ->with(['applicant', 'registration.applicant', 'registration.apl01Form', 'registration.apl02Form', 'registration.mitra', 'registration.tuk'])
            ->orderBy('id')
            ->get();

        $participantRows = [];
        $apl01Verified = 0;
        $apl02Accepted = 0;
        $registrationVerified = 0;
        $distribution = [];

        foreach ($participants as $participant) {
            $registration = $participant->registration;
            $apl01 = $registration?->apl01Form;
            $apl02 = $registration?->apl02Form;

            if ($apl01?->status?->value === 'verified' || $apl01?->status?->value === 'approved') {
                $apl01Verified++;
            }
            if ($apl02?->status?->value === 'accepted') {
                $apl02Accepted++;
            }
            if ($registration?->status?->value === 'verified') {
                $registrationVerified++;
            }

            $mitraName = $registration?->mitra?->name ?? '-';
            $distribution[$mitraName] = ($distribution[$mitraName] ?? 0) + 1;

            $participantRows[] = [
                $participant->applicant?->name ?? '-',
                $registration?->registration_number ?? '-',
                $registration?->status?->label() ?? '-',
                $apl01?->status?->label() ?? '-',
                $apl02?->status?->label() ?? '-',
                $mitraName,
                $participant->status?->label() ?? '-',
            ];
        }

        $assessors = $schedule->scheduleAssessors()
            ->whereIn('status', $this->scope->validAssignmentStatuses())
            ->with(['assessor.user'])
            ->orderBy('id')
            ->get()
            ->map(fn ($assignment): array => [
                $assignment->assessor?->user?->name ?? $assignment->assessor?->name ?? '-',
                $assignment->assessor?->registration_number ?? '-',
                $assignment->roleLabel(),
                $assignment->status?->label() ?? '-',
            ])->all();

        $units = CompetencyUnit::query()
            ->where('scheme_id', $schedule->scheme_id)
            ->with(['elements.performanceCriteria'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $unitRows = [];
        foreach ($units as $unit) {
            if ($unit->elements->isEmpty()) {
                $unitRows[] = [$unit->code, $unit->title, '-', '-', '-'];

                continue;
            }
            foreach ($unit->elements as $element) {
                if ($element->performanceCriteria->isEmpty()) {
                    $unitRows[] = [$unit->code.' '.$unit->title, $element->code.' '.$element->title, '-', '-'];

                    continue;
                }
                foreach ($element->performanceCriteria as $criterion) {
                    $unitRows[] = [
                        $unit->code.' '.$unit->title,
                        $element->code.' '.$element->title,
                        $criterion->code ?? '-',
                        $criterion->description ?? $criterion->title ?? '-',
                    ];
                }
            }
        }

        $tuk = $schedule->tuk;
        $facilities = $tuk?->facilityItems()->orderBy('category')->orderBy('name')->get() ?? collect();
        $facilityRows = $facilities->map(fn ($facility): array => [
            $facility->name,
            $facility->category ?: '-',
            (string) ($facility->quantity ?? 1),
            $facility->condition?->value ? ucfirst((string) $facility->condition->value) : '-',
            $facility->notes ?: '-',
        ])->all();

        $instruments = AssessmentInstrument::query()
            ->where('scheme_id', $schedule->scheme_id)
            ->where(function ($query) use ($schedule): void {
                $query->whereNull('scheme_version_id')
                    ->when($schedule->scheme_version_id, fn ($q, $versionId) => $q->orWhere('scheme_version_id', $versionId));
            })
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $instrumentRows = $instruments->map(fn (AssessmentInstrument $instrument): array => [
            $instrument->code,
            $instrument->title,
            $instrument->typeLabel(),
            $instrument->version ?: '1.0',
            $instrument->isUsable() ? 'Dapat digunakan' : 'Tidak aktif',
        ])->all();

        $executionInstruments = AssessmentExecutionInstrument::query()
            ->whereHas('execution', fn ($query) => $query->where('assessment_schedule_id', $schedule->getKey()))
            ->with('execution')
            ->get();

        $snapshotRows = $executionInstruments->map(function ($item): array {
            $snapshot = (array) $item->instrument_snapshot;
            $sections = (array) ($snapshot['sections'] ?? []);
            $items = collect($sections)->sum(fn ($section): int => count((array) ($section['items'] ?? [])));

            return [
                $item->execution?->execution_number ?? '-',
                $snapshot['code'] ?? '-',
                $snapshot['title'] ?? '-',
                $snapshot['type_label'] ?? ($snapshot['type'] ?? '-'),
                $snapshot['version'] ?? $item->instrument_version,
                (string) count($sections),
                (string) $items,
                $item->status,
            ];
        })->all();

        $blocks = [
            ['type' => 'kv', 'title' => 'A. Identitas Jadwal dan Penyelenggara', 'rows' => [
                'Nomor Jadwal' => $schedule->schedule_number ?: '-',
                'Judul' => $schedule->title ?: '-',
                'Skema' => ($schedule->scheme?->name ?? '-').' (versi '.($schedule->schemeVersion?->version ?? $schedule->scheme_version_snapshot ?? '-').')',
                'Tanggal / Waktu' => ($schedule->assessment_date?->format('d-m-Y') ?? '-').' / '.($schedule->start_time ?: '-').' s.d. '.($schedule->end_time ?: '-'),
                'Status Jadwal' => $schedule->status?->label() ?? '-',
                'TUK' => ($schedule->tuk?->name ?? $schedule->tuk_name_snapshot ?? '-').' - '.($schedule->tuk?->status?->label() ?? '-'),
                'Alamat TUK' => $schedule->tuk?->address ?? $schedule->tuk_address_snapshot ?? '-',
                'Mitra' => $schedule->mitra?->name ?? '-',
                'Kapasitas' => (string) ($schedule->participant_capacity ?? 0),
                'Lokasi / Ruang' => trim(implode(' / ', array_filter([$schedule->location_name, $schedule->room_name]))) ?: '-',
            ]],
            ['type' => 'table', 'title' => 'B. Peserta dan Kelengkapan Administrasi', 'headers' => ['Nama Asesi', 'No Pendaftaran', 'Status Pendaftaran', 'APL-01', 'APL-02', 'Mitra', 'Status Peserta'], 'rows' => $participantRows],
            ['type' => 'kv', 'title' => 'C. Ringkasan Kelengkapan Administrasi', 'rows' => [
                'Jumlah Peserta Aktif' => (string) $participants->count(),
                'Pendaftaran Terverifikasi' => $registrationVerified.' dari '.$participants->count(),
                'APL-01 Terverifikasi' => $apl01Verified.' dari '.$participants->count(),
                'APL-02 Diterima' => $apl02Accepted.' dari '.$participants->count(),
            ]],
            ['type' => 'table', 'title' => 'D. Distribusi Peserta per Mitra', 'headers' => ['Mitra', 'Jumlah Peserta'], 'rows' => collect($distribution)->map(fn ($count, $name): array => [$name, (string) $count])->values()->all()],
            ['type' => 'table', 'title' => 'E. Asesor Bertugas (Penugasan Valid)', 'headers' => ['Nama Asesor', 'No Registrasi', 'Peran', 'Status Penugasan'], 'rows' => $assessors],
            ['type' => 'table', 'title' => 'F. Unit Kompetensi, Elemen, dan Kriteria Unjuk Kerja', 'headers' => ['Unit Kompetensi', 'Elemen', 'Kode KUK', 'Kriteria Unjuk Kerja'], 'rows' => $unitRows],
            ['type' => 'table', 'title' => 'G. Kesiapan TUK dan Fasilitas', 'headers' => ['Fasilitas', 'Kategori', 'Jumlah', 'Kondisi', 'Catatan'], 'rows' => $facilityRows],
            ['type' => 'table', 'title' => 'H. Instrumen Asesmen Aktif', 'headers' => ['Kode', 'Judul', 'Jenis', 'Versi', 'Ketersediaan'], 'rows' => $instrumentRows],
            ['type' => 'table', 'title' => 'I. Snapshot Instrumen Pelaksanaan', 'headers' => ['No Pelaksanaan', 'Kode', 'Judul', 'Jenis', 'Versi', 'Bagian', 'Item', 'Status'], 'rows' => $snapshotRows],
            ['type' => 'text', 'text' => 'Dokumen persiapan ini adalah ringkasan internal administrasi asesmen. Kekosongan data ditampilkan apa adanya; tidak ada klaim kesiapan resmi BNSP.'],
        ];

        return [
            'document' => $document,
            'title' => 'DOKUMEN PERSIAPAN ASESMEN',
            'subtitle' => 'Administrasi Persiapan Pelaksanaan Asesmen',
            'template_type' => null,
            'blocks' => $blocks,
            'signers' => [
                ['label' => 'Admin LSP / Perencana', 'name' => '................................', 'title' => ''],
                ['label' => 'Admin TUK', 'name' => '................................', 'title' => ''],
            ],
            'filename' => 'dokumen-persiapan-'.($schedule->schedule_number ?: $schedule->getKey()).'.pdf',
            'backUrl' => route('admin.assessment-admin.preparation.index'),
        ];
    }

    public function recordPrint(AssessmentAdminDocument $document, User $actor, Request $request, string $format): AssessmentAdminDocument
    {
        return $this->registry->recordPrint($document, $actor, $request, $format);
    }
}
