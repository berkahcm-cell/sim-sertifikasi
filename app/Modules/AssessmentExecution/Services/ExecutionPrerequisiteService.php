<?php

namespace App\Modules\AssessmentExecution\Services;

use App\Enums\Apl02Status;
use App\Enums\FormStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ScheduleApplicantStatus;
use App\Enums\ScheduleStatus;
use App\Modules\AssessorAssignment\Services\AssignmentReadinessService;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use Illuminate\Validation\ValidationException;

/**
 * Pemeriksaan backend prasyarat pelaksanaan asesmen.
 */
class ExecutionPrerequisiteService
{
    public function __construct(private readonly AssignmentReadinessService $assignments) {}

    /**
     * @return array{ready: bool, reasons: list<string>, checks: array<string, bool>}
     */
    public function evaluate(AssessmentSchedule $schedule, Registration $registration, bool $forStart = false): array
    {
        $reasons = [];
        $checks = [];

        $checks['jadwal_aktif'] = in_array($schedule->status, [
            ScheduleStatus::Confirmed,
            ScheduleStatus::InProgress,
            ScheduleStatus::Scheduled,
            ScheduleStatus::Full,
            ScheduleStatus::Open,
        ], true);

        if (! $checks['jadwal_aktif']) {
            $reasons[] = 'Jadwal asesmen belum dikonfirmasi atau tidak aktif.';
        }

        $readiness = $this->assignments->snapshot($schedule);
        $checks['penugasan_asesor'] = $readiness['is_ready'];

        if (! $checks['penugasan_asesor']) {
            array_push($reasons, ...$readiness['reasons']);
        }

        $checks['pendaftaran_terverifikasi'] = $registration->status === RegistrationStatus::Verified;

        if (! $checks['pendaftaran_terverifikasi']) {
            $reasons[] = 'Pendaftaran asesi belum terverifikasi.';
        }

        $participant = $schedule->scheduleApplicants()
            ->where('registration_id', $registration->getKey())
            ->first();

        $checks['peserta_pada_jadwal'] = $participant !== null
            && in_array($participant->status, [
                ScheduleApplicantStatus::Registered,
                ScheduleApplicantStatus::Confirmed,
                ScheduleApplicantStatus::Scheduled,
            ], true);

        if (! $checks['peserta_pada_jadwal']) {
            $reasons[] = 'Peserta belum terdaftar aktif pada jadwal ini.';
        }

        if ($forStart) {
            $apl01 = $registration->apl01Form;
            $apl02 = $registration->apl02Form;

            $checks['apl01_terverifikasi'] = $apl01?->status === FormStatus::Verified;

            if (! $checks['apl01_terverifikasi']) {
                $reasons[] = 'APL-01 belum diverifikasi.';
            }

            $checks['apl02_diterima'] = $apl02?->status === Apl02Status::Accepted;

            if (! $checks['apl02_diterima']) {
                $reasons[] = 'APL-02 belum diterima secara administratif.';
            }
        }

        return [
            'ready' => ! in_array(false, $checks, true),
            'reasons' => array_values(array_unique($reasons)),
            'checks' => $checks,
        ];
    }

    public function assertReady(AssessmentSchedule $schedule, Registration $registration, bool $forStart = false): void
    {
        $result = $this->evaluate($schedule, $registration, $forStart);

        if ($result['ready']) {
            return;
        }

        throw ValidationException::withMessages([
            'prasyarat' => $result['reasons'],
        ]);
    }
}
