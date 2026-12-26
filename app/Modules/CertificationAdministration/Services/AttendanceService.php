<?php

namespace App\Modules\CertificationAdministration\Services;

use App\Enums\AttendanceStatus;
use App\Enums\ScheduleApplicantStatus;
use App\Models\User;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Support\DocumentType;
use App\Modules\CertificationAdministration\Support\TemplateType;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use Illuminate\Http\Request;

final class AttendanceService
{
    public function __construct(
        private readonly DocumentRegistryService $registry,
        private readonly AssessmentAdminScopeService $scope,
    ) {}

    /**
     * @return array{rows: list<array<string, mixed>>, summary: array<string, int>, schedule: AssessmentSchedule}
     */
    public function applicantData(AssessmentSchedule $schedule): array
    {
        $schedule->loadMissing(['scheme', 'schemeVersion', 'tuk', 'mitra']);
        $records = $schedule->attendanceRecords()->get()->keyBy('registration_id');
        $participants = $schedule->scheduleApplicants()
            ->whereIn('status', ScheduleApplicantStatus::occupyingValues())
            ->with(['applicant', 'registration'])
            ->orderBy('id')
            ->get();

        $rows = [];
        $summary = ['hadir' => 0, 'terlambat' => 0, 'tidak_hadir' => 0, 'izin' => 0, 'belum_konfirmasi' => 0];

        foreach ($participants as $participant) {
            $record = $records->get($participant->registration_id);
            $label = 'Belum dikonfirmasi';

            if ($record) {
                $label = match ($record->status) {
                    AttendanceStatus::Present => 'Hadir',
                    AttendanceStatus::Late => 'Terlambat',
                    AttendanceStatus::Absent => 'Tidak Hadir',
                    AttendanceStatus::Excused => 'Izin',
                };
            } elseif ($participant->status === ScheduleApplicantStatus::Attended) {
                $label = 'Hadir';
            } elseif ($participant->status === ScheduleApplicantStatus::Absent) {
                $label = 'Tidak Hadir';
            }

            $key = match ($label) {
                'Hadir' => 'hadir',
                'Terlambat' => 'terlambat',
                'Tidak Hadir' => 'tidak_hadir',
                'Izin' => 'izin',
                default => 'belum_konfirmasi',
            };
            $summary[$key]++;

            $rows[] = [
                'applicant' => $participant->applicant?->name ?? '-',
                'registration' => $participant->registration?->registration_number ?? '-',
                'status' => $label,
                'check_in' => $record?->check_in_at?->timezone('Asia/Jakarta')->format('H:i') ?? '-',
                'check_out' => $record?->check_out_at?->timezone('Asia/Jakarta')->format('H:i') ?? '-',
                'notes' => $record?->notes ?: '-',
                'participant_status' => $participant->status?->label() ?? '-',
            ];
        }

        return ['rows' => $rows, 'summary' => $summary, 'schedule' => $schedule];
    }

    /**
     * @return array{rows: list<array<string, mixed>>, schedule: AssessmentSchedule}
     */
    public function assessorData(AssessmentSchedule $schedule): array
    {
        $schedule->loadMissing(['scheme', 'tuk', 'mitra']);

        $assignments = $schedule->scheduleAssessors()
            ->whereIn('status', $this->scope->validAssignmentStatuses())
            ->with(['assessor.user'])
            ->orderBy('id')
            ->get();

        $rows = [];
        foreach ($assignments as $assignment) {
            $rows[] = [
                'name' => $assignment->assessor?->user?->name ?? $assignment->assessor?->name ?? '-',
                'registration' => $assignment->assessor?->registration_number ?? '-',
                'role' => $assignment->roleLabel(),
                'assignment_status' => $assignment->status?->label() ?? '-',
                'assignment_number' => $assignment->assignment_number ?: '-',
                'confirmed_at' => $assignment->confirmed_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-',
            ];
        }

        return ['rows' => $rows, 'schedule' => $schedule];
    }

    public function ensureDocument(User $actor, AssessmentSchedule $schedule, bool $assessor): AssessmentAdminDocument
    {
        $type = $assessor ? DocumentType::AttendanceAssessor : DocumentType::AttendanceApplicant;
        $schedule->loadMissing(['scheme', 'tuk', 'mitra']);

        return $this->registry->ensureDraft($type, $type->value.':schedule:'.$schedule->getKey(), [
            'title' => $type->label().' - '.($schedule->schedule_number ?: $schedule->displayTitle()),
            'assessment_schedule_id' => $schedule->getKey(),
            'tuk_id' => $schedule->tuk_id,
            'scheme_id' => $schedule->scheme_id,
            'source_type' => AssessmentSchedule::class,
            'source_id' => $schedule->getKey(),
            'metadata' => [
                'schedule_number' => $schedule->schedule_number,
                'scheme_name' => $schedule->scheme?->name,
                'tuk_name' => $schedule->tuk?->name,
                'mitra_id' => $schedule->mitra_id,
                'assessor_scope' => $assessor,
                'internal_label' => config('sim_serti.assessment_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO'),
            ],
        ], $actor);
    }

    /**
     * @return array<string, mixed>
     */
    public function presentData(User $actor, AssessmentSchedule $schedule, AssessmentAdminDocument $document, bool $assessor): array
    {
        $schedule->loadMissing(['scheme', 'schemeVersion', 'tuk', 'mitra', 'creator']);
        $blocks = [
            ['type' => 'kv', 'title' => 'Identitas Jadwal', 'rows' => [
                'Nomor Jadwal' => $schedule->schedule_number ?: '-',
                'Judul' => $schedule->title ?: '-',
                'Skema' => ($schedule->scheme?->name ?? $schedule->scheme_name_snapshot ?? '-').' (versi '.($schedule->schemeVersion?->version ?? $schedule->scheme_version_snapshot ?? '-').')',
                'Tanggal Asesmen' => $schedule->assessment_date?->format('d-m-Y') ?? '-',
                'Waktu' => trim(($schedule->start_time ?: '-').' s.d. '.($schedule->end_time ?: '-')),
                'TUK' => $schedule->tuk?->name ?? $schedule->tuk_name_snapshot ?? '-',
                'Alamat TUK' => $schedule->tuk?->address ?? $schedule->tuk_address_snapshot ?? '-',
                'Mitra' => $schedule->mitra?->name ?? '-',
                'Lokasi' => trim(implode(' / ', array_filter([$schedule->location_name, $schedule->room_name]))) ?: '-',
            ]],
        ];

        if ($assessor) {
            $data = $this->assessorData($schedule);
            $blocks[] = ['type' => 'table', 'title' => 'Daftar Hadir Asesor (Penugasan Valid)', 'headers' => ['No', 'Nama Asesor', 'No Registrasi', 'Peran', 'Status Penugasan', 'Nomor Penugasan', 'Dikonfirmasi'], 'rows' => array_map(
                fn (array $row, int $i): array => [$i + 1, $row['name'], $row['registration'], $row['role'], $row['assignment_status'], $row['assignment_number'], $row['confirmed_at']],
                $data['rows'],
                array_keys($data['rows']),
            )];
            $signers = [
                ['label' => 'Asesor Utama', 'name' => $data['rows'][0]['name'] ?? '................................', 'title' => ''],
                ['label' => 'Admin TUK / Penyelenggara', 'name' => '................................', 'title' => ''],
            ];
            $variant = 'assessor';
        } else {
            $data = $this->applicantData($schedule);
            $blocks[] = ['type' => 'table', 'title' => 'Daftar Hadir Asesi', 'headers' => ['No', 'Nama Asesi', 'No Pendaftaran', 'Status Kehadiran', 'Check-in', 'Check-out', 'Catatan'], 'rows' => array_map(
                fn (array $row, int $i): array => [$i + 1, $row['applicant'], $row['registration'], $row['status'], $row['check_in'], $row['check_out'], $row['notes']],
                $data['rows'],
                array_keys($data['rows']),
            )];
            $blocks[] = ['type' => 'kv', 'title' => 'Rekap Kehadiran', 'rows' => [
                'Hadir' => (string) $data['summary']['hadir'],
                'Terlambat' => (string) $data['summary']['terlambat'],
                'Tidak Hadir' => (string) $data['summary']['tidak_hadir'],
                'Izin' => (string) $data['summary']['izin'],
                'Belum Dikonfirmasi' => (string) $data['summary']['belum_konfirmasi'],
            ]];
            $signers = [
                ['label' => 'Asesor / Penguji', 'name' => '................................', 'title' => ''],
                ['label' => 'Admin TUK / Penyelenggara', 'name' => '................................', 'title' => ''],
            ];
            $variant = 'applicant';
        }

        $blocks[] = ['type' => 'text', 'text' => 'Dokumen ini adalah daftar hadir internal LSP Komsindo. Kehadiran dicatat dari data jadwal dan record kehadiran pada SIM-SERTI KOMSINDO; kolom tanda tangan tidak dipalsukan.'];

        return [
            'document' => $document,
            'title' => $assessor ? 'DAFTAR HADIR ASESOR' : 'DAFTAR HADIR ASESI',
            'subtitle' => 'Administrasi Asesmen - '.$variant,
            'template_type' => TemplateType::Attendance,
            'blocks' => $blocks,
            'signers' => $signers,
            'filename' => ($assessor ? 'daftar-hadir-asesor-' : 'daftar-hadir-asesi-').($schedule->schedule_number ?: $schedule->getKey()).'.pdf',
            'backUrl' => route('admin.assessment-admin.attendance.'.($assessor ? 'assessor' : 'applicant').'.index'),
        ];
    }

    public function recordPrint(AssessmentAdminDocument $document, User $actor, Request $request, string $format): AssessmentAdminDocument
    {
        return $this->registry->recordPrint($document, $actor, $request, $format, ['content_hash' => $document->content_hash]);
    }
}
