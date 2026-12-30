<?php

namespace App\Modules\PhysicalCertificationAdministration\Services;

use App\Models\FileAttachment;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentType;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\AttendanceRecord;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\Scheduling\Models\ScheduleAssessor;

/**
 * Sumber data tunggal dokumen fisik dari tabel inti tanpa duplikasi data.
 * Semua nilai kompetensi diambil dari modul hasil asesmen/keputusan yang
 * berwenang, bukan dihitung dari persentase.
 */
final class PhysicalSourceDataService
{
    /** @var list<string> */
    public const VALID_ASSIGNMENT_STATUSES = ['accepted', 'confirmed', 'completed'];

    /** @var list<string> */
    public const COMPLETED_RESULT_STATUSES = ['reviewed', 'closed'];

    /** @var list<string> */
    public const FINAL_DECISION_STATUSES = ['competent', 'not_yet_competent'];

    public function __construct(private readonly ApplicationSettingsService $settings) {}

    public function source(AssessmentSchedule $schedule): array
    {
        $schedule->loadMissing(['scheme', 'schemeVersion', 'tuk', 'mitra', 'creator']);

        $participants = $this->participants($schedule);
        $registrationIds = collect($participants)->pluck('registration_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        $assessors = $this->assessors($schedule);
        $results = $this->results($schedule, $registrationIds);
        $decisions = $this->decisions($registrationIds);
        $certificates = $this->certificates($registrationIds, collect($decisions)->pluck('id')->all());
        $documentation = $this->documentation($schedule);
        $attendance = $this->attendance($schedule, $registrationIds);

        $scheme = $schedule->scheme;
        $tuk = $schedule->tuk;
        $mitra = $schedule->mitra;

        $activity = [
            'id' => $schedule->id,
            'schedule_number' => $schedule->schedule_number,
            'title' => $schedule->title ?: $scheme?->name,
            'status' => $schedule->status?->value,
            'status_label' => $schedule->status?->label(),
            'assessment_date' => $schedule->assessment_date?->toDateString(),
            'start_time' => $this->time($schedule->start_time),
            'end_time' => $this->time($schedule->end_time),
            'location' => $schedule->location_name ?: $schedule->location,
            'room' => $schedule->room_name,
            'mode' => $schedule->mode,
            'notes' => $schedule->notes,
            'scheme' => [
                'id' => $schedule->scheme_id,
                'code' => $scheme?->code,
                'name' => $schedule->scheme_name_snapshot ?: $scheme?->name,
                'version' => $schedule->scheme_version_snapshot ?: $scheme?->version,
            ],
            'tuk' => [
                'id' => $schedule->tuk_id,
                'code' => $tuk?->code,
                'name' => $schedule->tuk_name_snapshot ?: $tuk?->name,
                'address' => $tuk?->address,
                'city' => $tuk?->city,
                'province' => $tuk?->province,
            ],
            'mitra' => [
                'id' => $schedule->mitra_id,
                'code' => $mitra?->code,
                'name' => $mitra?->name,
            ],
            'organizer' => [
                'name' => $schedule->creator?->name,
                'lsp_name' => $this->settings->identity()['lsp_name'] ?? config('sim_serti.organization'),
            ],
        ];

        $completedResults = array_values(array_filter($results, fn (array $row) => in_array($row['result_status'], self::COMPLETED_RESULT_STATUSES, true)));
        $finalDecisions = array_values(array_filter($decisions, fn (array $row) => $row['is_counted_final'] === true));

        return [
            'schema_version' => 1,
            'generated_at' => now(config('sim_serti.physical_admin.timezone', 'Asia/Jakarta'))->toIso8601String(),
            'activity' => $activity,
            'participants' => $participants,
            'assessors' => $assessors,
            'attendance' => $attendance,
            'results' => $results,
            'completed_results' => $completedResults,
            'decisions' => $decisions,
            'final_decisions' => $finalDecisions,
            'certificates' => $certificates,
            'documentation' => $documentation,
            'summary' => [
                'participants_count' => count($participants),
                'assessors_count' => count($assessors),
                'results_count' => count($results),
                'completed_results_count' => count($completedResults),
                'final_decisions_count' => count($finalDecisions),
                'certificates_count' => count($certificates),
                'documentation_count' => count($documentation),
            ],
            'verification' => $this->verificationSummary($schedule->status?->value, $completedResults, $finalDecisions),
        ];
    }

    public function contentFor(DocumentType $type, AssessmentSchedule $schedule): array
    {
        $source = $this->source($schedule);

        return [
            ...$source,
            'document_type' => $type->value,
            'document_title' => $type->label(),
            'internal_label' => config('sim_serti.physical_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO'),
            'statement' => $this->statementFor($type),
            'manual_rows' => [],
            'correction_note' => null,
        ];
    }

    public function titleFor(DocumentType $type, AssessmentSchedule $schedule): string
    {
        if ($type === DocumentType::SuratKeteranganTuk) {
            return $type->label();
        }

        return $type->label().' - '.($schedule->schedule_number ?: 'Kegiatan #'.$schedule->id);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function signerDefaults(DocumentType $type, AssessmentSchedule $schedule): array
    {
        $lspName = (string) ($this->settings->identity()['lsp_name'] ?? 'LSP Komsindo');
        $signers = [[
            'role_label' => 'Pihak LSP KOMSINDO',
            'position' => 'Pejabat Berwenang LSP',
            'name' => null,
            'organization' => $lspName,
            'authorization_note' => 'Area tanda tangan basah manual; bukan tanda tangan elektronik tersertifikasi.',
            'is_manual' => true,
            'sort_order' => 1,
        ]];

        if ($type === DocumentType::SuratKeteranganTuk) {
            $signers[] = [
                'role_label' => 'Penanggung Jawab TUK',
                'position' => 'Pengelola Tempat Uji Kompetensi',
                'name' => null,
                'organization' => $schedule->tuk_name_snapshot ?: $schedule->tuk?->name,
                'authorization_note' => 'Surat keterangan internal LSP untuk penggunaan TUK; bukan lisensi resmi BNSP.',
                'is_manual' => true,
                'sort_order' => 2,
            ];
        } elseif (in_array($type, [DocumentType::BeritaAcaraPelaksanaan, DocumentType::BeritaAcaraVerifikasi, DocumentType::BeritaAcaraPelaksanaan], true)) {
            $signers[] = [
                'role_label' => 'Asesor / Pihak Terkait',
                'position' => 'Pemeriksa Administratif',
                'name' => null,
                'organization' => $lspName,
                'authorization_note' => 'Area tanda tangan manual.',
                'is_manual' => true,
                'sort_order' => 2,
            ];
        }

        return $signers;
    }

    /** @return list<array<string, mixed>> */
    public function participants(AssessmentSchedule $schedule): array
    {
        $rows = ScheduleApplicant::query()
            ->where('assessment_schedule_id', $schedule->id)
            ->with(['registration.applicant', 'applicant'])
            ->orderBy('id')
            ->get();

        return $rows->map(function (ScheduleApplicant $row): array {
            $applicant = $row->applicant ?? $row->registration?->applicant;
            $registration = $row->registration;

            return [
                'schedule_applicant_id' => $row->id,
                'registration_id' => $row->registration_id,
                'registration_number' => $registration?->registration_number,
                'applicant_id' => $row->applicant_id,
                'applicant_number' => $applicant?->applicant_number,
                'name' => $applicant?->name,
                'nik' => $applicant?->maskedNik(),
                'email' => $applicant?->email,
                'phone' => $applicant?->phone,
                'status' => $row->status?->value,
                'status_label' => $row->status?->label(),
                'registration_status' => $registration?->status?->value,
            ];
        })->all();
    }

    /** @return list<array<string, mixed>> */
    public function assessors(AssessmentSchedule $schedule): array
    {
        $rows = ScheduleAssessor::query()
            ->where('assessment_schedule_id', $schedule->id)
            ->whereIn('status', self::VALID_ASSIGNMENT_STATUSES)
            ->with('assessor')
            ->orderBy('id')
            ->get();

        return $rows->map(function (ScheduleAssessor $row): array {
            $assessor = $row->assessor;

            return [
                'assignment_id' => $row->id,
                'assignment_number' => $row->assignment_number,
                'assessor_id' => $row->assessor_id,
                'name' => $assessor?->name,
                'registration_number' => $assessor?->registration_number,
                'email' => $assessor?->email,
                'phone' => $assessor?->phone,
                'role' => $row->role?->value,
                'role_label' => method_exists($row->role, 'label') ? $row->role->label() : (string) $row->role?->value,
                'status' => $row->status?->value,
                'status_label' => $row->status?->label(),
                'assigned_at' => $row->assigned_at?->toDateTimeString(),
            ];
        })->all();
    }

    /** @return list<array<string, mixed>> */
    private function attendance(AssessmentSchedule $schedule, array $registrationIds): array
    {
        if ($registrationIds === []) {
            return [];
        }

        return AttendanceRecord::query()
            ->where('assessment_schedule_id', $schedule->id)
            ->whereIn('registration_id', $registrationIds)
            ->orderBy('id')
            ->get()
            ->map(fn (AttendanceRecord $record): array => [
                'id' => $record->id,
                'registration_id' => $record->registration_id,
                'status' => $record->status?->value,
                'status_label' => $record->status?->label(),
                'check_in_at' => $record->check_in_at?->toDateTimeString(),
                'check_out_at' => $record->check_out_at?->toDateTimeString(),
                'notes' => $record->notes,
            ])->all();
    }

    /** @return list<array<string, mixed>> */
    private function results(AssessmentSchedule $schedule, array $registrationIds): array
    {
        $query = AssessmentResult::query()
            ->with(['registration.applicant', 'leadAssessor'])
            ->where(function ($q) use ($schedule, $registrationIds): void {
                $q->whereHas('assessment', fn ($a) => $a->where('assessment_schedule_id', $schedule->id));
                if ($registrationIds !== []) {
                    $q->orWhereIn('registration_id', $registrationIds);
                }
            })
            ->orderByDesc('id');

        return $query->get()->map(function (AssessmentResult $result): array {
            $applicant = $result->registration?->applicant;

            return [
                'id' => $result->id,
                'result_number' => $result->result_number,
                'registration_id' => $result->registration_id,
                'applicant_name' => $applicant?->name,
                'applicant_number' => $applicant?->applicant_number,
                'assessor_name' => $result->leadAssessor?->name,
                'result_status' => $result->result_status?->value,
                'result_status_label' => $result->result_status?->label(),
                'recommendation' => $result->assessor_recommendation?->value,
                'recommendation_label' => $result->assessor_recommendation?->label(),
                'result' => $result->result?->value,
                'result_label' => $result->result?->label(),
                'submitted_at' => $result->submitted_at?->toDateTimeString(),
                'reviewed_at' => $result->reviewed_at?->toDateTimeString(),
            ];
        })->all();
    }

    /** @return list<array<string, mixed>> */
    private function decisions(array $registrationIds): array
    {
        if ($registrationIds === []) {
            return [];
        }

        $decisions = CertificationDecision::query()
            ->with(['registration.applicant', 'assessmentResult'])
            ->whereIn('registration_id', $registrationIds)
            ->orderByDesc('is_current')
            ->orderByDesc('version_number')
            ->orderByDesc('id')
            ->get();

        $certificates = Certificate::query()
            ->whereIn('certification_decision_id', $decisions->pluck('id')->all())
            ->get()
            ->keyBy('certification_decision_id');
        $currentByRegistration = $decisions->where('is_current', true)->keyBy('registration_id');

        return $decisions->map(function (CertificationDecision $decision) use ($certificates, $currentByRegistration): array {
            $status = $decision->decision_status?->value;
            $isCurrent = (bool) $decision->is_current;
            $certificate = $certificates->get($decision->id);
            $applicant = $decision->registration?->applicant;

            return [
                'id' => $decision->id,
                'registration_id' => $decision->registration_id,
                'applicant_name' => $applicant?->name,
                'applicant_number' => $applicant?->applicant_number,
                'result_number' => $decision->assessmentResult?->result_number,
                'assessor_recommendation' => $decision->assessor_recommendation?->value,
                'assessor_recommendation_label' => $decision->assessor_recommendation?->label(),
                'decision_number' => $decision->decision_number,
                'decision_status' => $status,
                'decision_status_label' => $decision->decision_status?->label(),
                'decision_reason' => $decision->decision_reason,
                'decided_at' => $decision->decided_at?->toDateTimeString(),
                'decided_by_name' => $decision->decided_by_name,
                'version_number' => $decision->version_number,
                'is_current' => $isCurrent,
                'is_counted_final' => $isCurrent && in_array((string) $status, self::FINAL_DECISION_STATUSES, true),
                'certificate' => $certificate ? [
                    'id' => $certificate->id,
                    'certificate_number' => $certificate->certificate_number,
                    'status' => $certificate->status?->value,
                    'status_label' => $certificate->status?->label(),
                    'issued_at' => $certificate->issued_at?->toDateTimeString(),
                    'valid_from' => $certificate->valid_from?->toDateString(),
                    'valid_until' => $certificate->valid_until?->toDateString(),
                ] : null,
            ];
        })->all();
    }

    /** @return list<array<string, mixed>> */
    private function certificates(array $registrationIds, array $decisionIds): array
    {
        if ($registrationIds === [] && $decisionIds === []) {
            return [];
        }

        return Certificate::query()
            ->with(['applicant', 'scheme', 'decision'])
            ->where(function ($q) use ($registrationIds, $decisionIds): void {
                if ($registrationIds !== []) {
                    $q->whereIn('registration_id', $registrationIds);
                }
                if ($decisionIds !== []) {
                    $q->orWhereIn('certification_decision_id', $decisionIds);
                }
            })
            ->orderByDesc('issued_at')
            ->get()
            ->map(fn (Certificate $certificate): array => [
                'id' => $certificate->id,
                'certificate_number' => $certificate->certificate_number,
                'applicant_name' => $certificate->applicant?->name,
                'applicant_number' => $certificate->applicant?->applicant_number,
                'scheme_name' => $certificate->scheme?->name,
                'decision_number' => $certificate->decision?->decision_number,
                'status' => $certificate->status?->value,
                'status_label' => $certificate->status?->label(),
                'issued_at' => $certificate->issued_at?->toDateTimeString(),
                'valid_from' => $certificate->valid_from?->toDateString(),
                'valid_until' => $certificate->valid_until?->toDateString(),
                'verification_code' => $certificate->verification_code,
            ])->all();
    }

    /** @return list<array<string, mixed>> */
    private function documentation(AssessmentSchedule $schedule): array
    {
        return FileAttachment::query()
            ->where('attachable_type', $schedule->getMorphClass())
            ->where('attachable_id', $schedule->id)
            ->orderBy('id')
            ->get()
            ->map(fn (FileAttachment $file): array => [
                'id' => $file->id,
                'category' => $file->category,
                'original_name' => $file->original_name,
                'mime_type' => $file->mime_type,
                'size' => $file->size,
                'path' => $file->path,
                'is_private' => (bool) $file->is_private,
                'uploaded_by' => $file->uploaded_by,
                'created_at' => $file->created_at?->toDateTimeString(),
            ])->all();
    }

    /**
     * @param  list<array<string, mixed>>  $completedResults
     * @param  list<array<string, mixed>>  $finalDecisions
     * @return array<string, mixed>
     */
    private function verificationSummary(?string $scheduleStatus, array $completedResults, array $finalDecisions): array
    {
        return [
            'schedule_completed' => $scheduleStatus === 'completed',
            'has_completed_results' => $completedResults !== [],
            'has_final_decisions' => $finalDecisions !== [],
            'execution_data_verified' => $scheduleStatus === 'completed' && ($completedResults !== [] || $finalDecisions !== []),
            'administrative_verification_only' => true,
        ];
    }

    private function statementFor(DocumentType $type): string
    {
        return match ($type) {
            DocumentType::KeputusanPelaksanaan => 'Keputusan pelaksanaan kegiatan uji kompetensi ini merupakan dokumen administrasi internal LSP KOMSINDO berdasarkan data jadwal yang tercatat pada sistem.',
            DocumentType::SuratTugasAsesor => 'Surat tugas ini menugaskan asesor yang tercatat sebagai penugasan sah pada jadwal kegiatan. Dokumen merupakan template internal LSP KOMSINDO.',
            DocumentType::SuratKeteranganTuk => 'Surat keterangan ini menyatakan bahwa Tempat Uji Kompetensi yang tercantum digunakan untuk kegiatan sertifikasi yang tercatat. Dokumen ini merupakan surat keterangan internal LSP KOMSINDO dan bukan lisensi atau pengakuan resmi BNSP.',
            DocumentType::BeritaAcaraPelaksanaan => 'Berita acara ini mencatat pelaksanaan asesmen berdasarkan data kehadiran dan pelaksanaan yang tercatat. Apabila berstatus draft sebelum kegiatan selesai, dokumen belum menyatakan asesmen telah dilaksanakan.',
            DocumentType::BeritaAcaraVerifikasi => 'Berita acara ini hanya merupakan verifikasi kelengkapan administrasi. Dokumen ini tidak mengubah rekomendasi Kompeten/Belum Kompeten asesor maupun keputusan sertifikasi.',
            DocumentType::RekapHasilAsesmen => 'Rekap hasil ini mengambil data hasil asesmen yang telah selesai/direview pada modul hasil asesmen. Nilai Kompeten/Belum Kompeten tidak dihitung dari persentase.',
            DocumentType::RekapKeputusanSertifikasi => 'Rekap ini memisahkan rekomendasi asesor, keputusan sertifikasi final yang berwenang, dan penerbitan sertifikat. Hanya keputusan final berstatus berlaku yang dihitung.',
            DocumentType::DaftarKelengkapanAdministrasi => 'Daftar kelengkapan administrasi memuat butir pemeriksaan sebelum, saat, dan setelah kegiatan sesuai pengaturan kelengkapan kegiatan.',
            default => 'Dokumen administrasi internal LSP KOMSINDO.',
        };
    }

    private function time(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return substr((string) $value, 0, 5);
    }
}
