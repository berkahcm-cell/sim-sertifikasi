<?php

namespace App\Modules\WhatsAppNotification\Services;

use App\Enums\Apl02Status;
use App\Enums\AssessmentStatus;
use App\Enums\AssessorAssignmentStatus;
use App\Enums\CertificationDecisionStatus;
use App\Enums\FormStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ScheduleStatus;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Models\Registration;
use App\Modules\Registration\Services\AdministrativeVerificationService;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleApplicant;

/**
 * Menghitung indikator progress sertifikasi dari data aktual modul terkait.
 *
 * Status kompeten hanya diambil dari keputusan sertifikasi final, bukan dari
 * APL-02 maupun rekomendasi asesor.
 */
class CertificationProgressService
{
    public const STEPS = [
        'pendaftaran' => 'Pendaftaran',
        'apl01' => 'APL-01',
        'verifikasi_administrasi' => 'Verifikasi administrasi',
        'apl02' => 'APL-02',
        'penjadwalan' => 'Penjadwalan',
        'penugasan_asesor' => 'Penugasan asesor',
        'pelaksanaan_asesmen' => 'Pelaksanaan asesmen',
        'rekomendasi_asesor' => 'Rekomendasi asesor',
        'keputusan_sertifikasi' => 'Keputusan sertifikasi',
        'penerbitan_sertifikat' => 'Penerbitan sertifikat',
    ];

    /**
     * @return array{
     *     items: list<array{key: string, label: string, status: string, status_label: string, detail: string, at: string|null}>,
     *     completed: int,
     *     total: int,
     *     percent: int,
     *     current_step: string,
     *     context: array<string, string>
     * }
     */
    public function evaluate(Registration $registration): array
    {
        $registration->loadMissing([
            'applicant',
            'scheme',
            'mitra',
            'tuk',
            'apl01Form',
            'apl02Form',
        ]);

        $apl01 = $registration->apl01Form;
        $apl02 = $registration->apl02Form;

        /** @var ScheduleApplicant|null $scheduleApplicant */
        $scheduleApplicant = ScheduleApplicant::query()
            ->with(['schedule.tuk', 'schedule.scheduleAssessors.assessor'])
            ->where('registration_id', $registration->getKey())
            ->whereHas('schedule', fn ($q) => $q->where('status', '!=', ScheduleStatus::Cancelled->value))
            ->orderByDesc('id')
            ->first();

        $schedule = $scheduleApplicant?->schedule;

        /** @var Assessment|null $assessment */
        $assessment = Assessment::query()
            ->with(['assessor', 'leadAssessor'])
            ->where('registration_id', $registration->getKey())
            ->orderByDesc('id')
            ->first();

        /** @var AssessmentResult|null $result */
        $result = AssessmentResult::query()
            ->where(function ($query) use ($registration): void {
                $query->where('registration_id', $registration->getKey())
                    ->orWhereHas('execution', fn ($q) => $q->where('registration_id', $registration->getKey()));
            })
            ->orderByDesc('version_number')
            ->orderByDesc('id')
            ->first();

        /** @var CertificationDecision|null $decision */
        $decision = CertificationDecision::query()
            ->where('registration_id', $registration->getKey())
            ->orderByDesc('is_current')
            ->orderByDesc('id')
            ->first();

        /** @var Certificate|null $certificate */
        $certificate = Certificate::query()
            ->where('registration_id', $registration->getKey())
            ->orderByDesc('id')
            ->first();

        $checklist = app(AdministrativeVerificationService::class)->checklist($registration);

        $items = [];

        // 1. Pendaftaran
        $regStatus = $registration->status;
        $items[] = $this->item(
            'pendaftaran',
            $this->mapProgressStatus(match ($regStatus) {
                RegistrationStatus::Verified => 'completed',
                RegistrationStatus::Submitted, RegistrationStatus::UnderReview => 'active',
                RegistrationStatus::Revision => 'attention',
                RegistrationStatus::Rejected, RegistrationStatus::Withdrawn => 'cancelled',
                default => 'pending',
            }),
            $regStatus?->label() ?? '-',
            $registration->registration_number ?: 'Belum bernomor',
            $registration->submitted_at ?? $registration->registered_at,
        );

        // 2. APL-01
        $apl01Status = $apl01?->status;
        $items[] = $this->item(
            'apl01',
            ! $apl01 ? 'pending' : match ($apl01Status) {
                FormStatus::Verified, FormStatus::Approved => 'completed',
                FormStatus::Submitted, FormStatus::UnderReview => 'active',
                FormStatus::Revision => 'attention',
                FormStatus::Rejected => 'cancelled',
                default => 'pending',
            },
            $apl01Status?->label() ?? 'Belum ada',
            $apl01?->form_number ?: ($apl01 ? 'Formulir APL-01 tersedia' : 'Belum ada formulir APL-01'),
            $apl01?->submitted_at ?? $apl01?->reviewed_at,
        );

        // 3. Verifikasi administrasi
        $adminState = match (true) {
            $regStatus === RegistrationStatus::Verified => 'completed',
            $checklist['ready'] && in_array($regStatus, [RegistrationStatus::Submitted, RegistrationStatus::UnderReview], true) => 'active',
            in_array($regStatus, [RegistrationStatus::Revision, RegistrationStatus::Rejected], true) => 'attention',
            default => 'pending',
        };
        $adminLabel = $regStatus === RegistrationStatus::Verified
            ? 'Terverifikasi'
            : ($checklist['ready'] ? 'Lengkap, menunggu persetujuan' : 'Belum lengkap');
        $items[] = $this->item(
            'verifikasi_administrasi',
            $adminState,
            $adminLabel,
            $checklist['blockers'] === [] ? 'Seluruh komponen administrasi lengkap.' : 'Belum lengkap: '.implode(', ', $checklist['blockers']),
            $registration->verified_at,
        );

        // 4. APL-02
        $apl02Status = $apl02?->status;
        $items[] = $this->item(
            'apl02',
            ! $apl02 ? 'pending' : match ($apl02Status) {
                Apl02Status::Accepted => 'completed',
                Apl02Status::Submitted, Apl02Status::UnderReview, Apl02Status::Resubmitted => 'active',
                Apl02Status::Revision => 'attention',
                Apl02Status::Rejected => 'cancelled',
                default => 'pending',
            },
            $apl02Status?->label() ?? 'Belum ada',
            $apl02 ? 'Status administratif APL-02 (bukan keputusan kompetensi).' : 'Belum ada formulir APL-02',
            $apl02?->submitted_at ?? $apl02?->reviewed_at,
        );

        // 5. Penjadwalan
        $scheduleStatus = $schedule?->status;
        $items[] = $this->item(
            'penjadwalan',
            ! $schedule ? 'pending' : match ($scheduleStatus) {
                ScheduleStatus::Completed => 'completed',
                ScheduleStatus::Confirmed, ScheduleStatus::InProgress => 'active',
                ScheduleStatus::Open, ScheduleStatus::Full, ScheduleStatus::Scheduled => 'active',
                ScheduleStatus::Rescheduled => 'attention',
                ScheduleStatus::Cancelled => 'cancelled',
                default => 'pending',
            },
            $scheduleStatus?->label() ?? 'Belum dijadwalkan',
            $schedule ? trim(($schedule->displayTitle()).' - '.($schedule->assessment_date?->format('d-m-Y') ?? '-').' '.substr((string) $schedule->start_time, 0, 5)) : 'Belum ada jadwal asesmen',
            $schedule?->published_at ?? $schedule?->confirmed_at,
        );

        // 6. Penugasan asesor
        $assignments = $schedule?->scheduleAssessors ?? collect();
        $activeAssignments = $assignments->filter(function ($assignment): bool {
            $status = $assignment->status;

            return $status instanceof AssessorAssignmentStatus
                && (in_array($status->value, AssessorAssignmentStatus::activeValues(), true)
                    || $status === AssessorAssignmentStatus::Completed);
        })->values();

        $assignmentNames = $activeAssignments
            ->map(fn ($assignment) => $assignment->assessor?->displayName() ?? $assignment->assessor?->name)
            ->filter()
            ->unique()
            ->implode(', ');

        $assignmentState = 'pending';
        if ($activeAssignments->isNotEmpty()) {
            $ready = $activeAssignments->contains(fn ($assignment): bool => in_array($assignment->status, [
                AssessorAssignmentStatus::Accepted,
                AssessorAssignmentStatus::Confirmed,
                AssessorAssignmentStatus::Completed,
            ], true));
            $assignmentState = $ready ? 'completed' : 'active';
        }

        $items[] = $this->item(
            'penugasan_asesor',
            $assignmentState,
            $activeAssignments->isNotEmpty() ? ($assignmentState === 'completed' ? 'Asesor ditugaskan' : 'Menunggu respons asesor') : 'Belum ada penugasan',
            $assignmentNames !== '' ? $assignmentNames : 'Belum ada penugasan asesor aktif',
            $activeAssignments->first()?->assigned_at,
        );

        // 7. Pelaksanaan asesmen
        $assessmentStatus = $assessment?->status;
        $items[] = $this->item(
            'pelaksanaan_asesmen',
            ! $assessment ? 'pending' : match ($assessmentStatus) {
                AssessmentStatus::Completed, AssessmentStatus::Closed, AssessmentStatus::Reviewed => 'completed',
                AssessmentStatus::InProgress, AssessmentStatus::Preparation,
                AssessmentStatus::Documentation, AssessmentStatus::Submitted => 'active',
                AssessmentStatus::ReturnedForCorrection => 'attention',
                AssessmentStatus::Cancelled => 'cancelled',
                default => 'pending',
            },
            $assessmentStatus?->label() ?? 'Belum dilaksanakan',
            $assessment ? ($assessment->execution_number ?: 'Pelaksanaan asesmen').' - '.($assessmentStatus?->label() ?? '-') : 'Belum ada pelaksanaan asesmen',
            $assessment?->started_at ?? $assessment?->submitted_at,
        );

        // 8. Rekomendasi asesor
        $recommendation = $result?->assessor_recommendation;
        $items[] = $this->item(
            'rekomendasi_asesor',
            ! $result ? 'pending' : match (true) {
                $recommendation !== null && $recommendation->isDecided() => 'completed',
                in_array($result->result_status?->value, ['submitted', 'under_review', 'resubmitted', 'reviewed', 'closed'], true) => 'active',
                default => 'pending',
            },
            $recommendation?->label() ?? ($result?->result_status?->label() ?? 'Belum ada'),
            $result
                ? 'Rekomendasi asesor bersifat arahan dan bukan keputusan sertifikasi final.'
                : 'Belum ada laporan hasil asesmen',
            $result?->submitted_at ?? $result?->reviewed_at,
        );

        // 9. Keputusan sertifikasi
        $decisionStatus = $decision?->decision_status;
        $items[] = $this->item(
            'keputusan_sertifikasi',
            ! $decision ? 'pending' : match ($decisionStatus) {
                CertificationDecisionStatus::Competent, CertificationDecisionStatus::NotYetCompetent => 'completed',
                CertificationDecisionStatus::Draft => 'pending',
                CertificationDecisionStatus::PendingReview, CertificationDecisionStatus::UnderReview => 'active',
                CertificationDecisionStatus::Returned, CertificationDecisionStatus::Deferred => 'attention',
                CertificationDecisionStatus::Cancelled => 'cancelled',
                default => 'pending',
            },
            $decisionStatus?->label() ?? 'Belum ada keputusan',
            $decision ? 'Keputusan final hanya sah dari modul Keputusan Sertifikasi.'.($decision->decision_number ? ' No: '.$decision->decision_number : '') : 'Belum ada keputusan sertifikasi',
            $decision?->decided_at ?? $decision?->updated_at,
        );

        // 10. Penerbitan sertifikat
        $items[] = $this->item(
            'penerbitan_sertifikat',
            ! $certificate ? 'pending' : match (true) {
                $certificate->revoked_at !== null => 'attention',
                $certificate->issued_at !== null => 'completed',
                default => 'pending',
            },
            $certificate?->status?->label() ?? 'Belum diterbitkan',
            $certificate ? 'Nomor: '.($certificate->certificate_number ?: '-') : 'Sertifikat belum diterbitkan',
            $certificate?->issued_at,
        );

        $completed = count(array_filter($items, fn (array $item): bool => $item['status'] === 'completed'));
        $total = count($items);
        $current = collect($items)->first(fn (array $item): bool => $item['status'] !== 'completed');

        $context = $this->buildContext(
            $registration,
            $apl01,
            $apl02,
            $schedule,
            $assessment,
            $result,
            $decision,
            $certificate,
            $activeAssignments,
        );

        return [
            'items' => $items,
            'completed' => $completed,
            'total' => $total,
            'percent' => $total > 0 ? (int) round($completed / $total * 100) : 0,
            'current_step' => $current['label'] ?? 'Selesai',
            'context' => $context,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function contextFor(Registration $registration): array
    {
        return $this->evaluate($registration)['context'];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, mixed>  $activeAssignments
     * @return array<string, string>
     */
    private function buildContext(
        Registration $registration,
        ?Apl01Form $apl01,
        ?Apl02Form $apl02,
        ?AssessmentSchedule $schedule,
        ?Assessment $assessment,
        ?AssessmentResult $result,
        ?CertificationDecision $decision,
        ?Certificate $certificate,
        $activeAssignments,
    ): array {
        $assessorNames = collect();

        foreach ($activeAssignments as $assignment) {
            if ($assignment->assessor) {
                $assessorNames->push($assignment->assessor->displayName());
            }
        }

        if ($assessment?->leadAssessor) {
            $assessorNames->push($assessment->leadAssessor->displayName());
        }

        if ($assessment?->assessor) {
            $assessorNames->push($assessment->assessor->displayName());
        }

        $assessmentStatusText = $assessment?->status?->label();

        if ($result?->assessor_recommendation?->isDecided()) {
            $assessmentStatusText = trim(($assessmentStatusText ? $assessmentStatusText.' - ' : '').'Rekomendasi: '.$result->assessor_recommendation->label());
        }

        return [
            'nama_asesi' => (string) ($registration->applicant?->name ?? '-'),
            'nomor_pendaftaran' => (string) ($registration->registration_number ?: '-'),
            'nama_skema' => (string) ($registration->scheme?->name ?? '-'),
            'nama_mitra' => (string) ($registration->mitra?->name ?? '-'),
            'nama_tuk' => (string) ($registration->tuk?->name ?? $schedule?->tuk?->name ?? $schedule?->tuk_name_snapshot ?? '-'),
            'tanggal_uji' => $schedule?->assessment_date?->format('d-m-Y') ?? '-',
            'waktu_uji' => $schedule ? trim(substr((string) $schedule->start_time, 0, 5).' - '.substr((string) $schedule->end_time, 0, 5)) : '-',
            'lokasi_uji' => (string) ($schedule?->location_name ?? $schedule?->location ?? '-'),
            'nama_asesor' => $assessorNames->filter()->unique()->implode(', ') ?: '-',
            'status_aplikasi' => (string) ($registration->status?->label() ?? '-'),
            'status_apl01' => (string) ($apl01?->status?->label() ?? 'Belum ada'),
            'status_apl02' => (string) ($apl02?->status?->label() ?? 'Belum ada'),
            'status_asesmen' => $assessmentStatusText ?: '-',
            'status_keputusan' => (string) ($decision?->decision_status?->label() ?? 'Belum ada'),
            'nomor_sertifikat' => (string) ($certificate?->certificate_number ?: '-'),
        ];
    }

    /**
     * @return array{key: string, label: string, status: string, status_label: string, detail: string, at: string|null}
     */
    private function item(string $key, string $status, string $statusLabel, string $detail, mixed $at = null): array
    {
        return [
            'key' => $key,
            'label' => self::STEPS[$key] ?? $key,
            'status' => $this->mapProgressStatus($status),
            'status_label' => $statusLabel,
            'detail' => $detail,
            'at' => $at instanceof \DateTimeInterface ? $at->format('d-m-Y H:i') : null,
        ];
    }

    private function mapProgressStatus(string $status): string
    {
        return match ($status) {
            'completed', 'active', 'attention', 'cancelled' => $status,
            default => 'pending',
        };
    }
}

