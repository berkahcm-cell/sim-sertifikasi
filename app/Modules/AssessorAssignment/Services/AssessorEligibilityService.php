<?php

namespace App\Modules\AssessorAssignment\Services;

use App\Enums\AssessorAssignmentRole;
use App\Enums\AssessorAssignmentStatus;
use App\Enums\AssessorStatus;
use App\Modules\AssessorAssignment\Support\AssessorEligibilityReport;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Support\Collection;

/**
 * Validasi kelayakan asesor sepenuhnya berjalan di backend.
 *
 * Hasil validasi tidak menyembunyikan asesor yang tidak memenuhi syarat;
 * alasan dikembalikan agar Admin LSP dapat memeriksa kendalanya.
 */
class AssessorEligibilityService
{
    public function __construct(
        private readonly AssessorScheduleConflictService $conflicts,
    ) {}

    public function evaluate(
        AssessmentSchedule $schedule,
        Assessor $assessor,
        AssessorAssignmentRole|string $role = AssessorAssignmentRole::MemberAssessor,
        ?ScheduleAssessor $ignore = null,
    ): AssessorEligibilityReport {
        $role = $role instanceof AssessorAssignmentRole
            ? $role
            : (AssessorAssignmentRole::tryFrom($role) ?? AssessorAssignmentRole::MemberAssessor);

        $ineligible = [];
        $review = [];
        $checks = [];

        // A. Status asesor dan akun.
        $profileActive = $assessor->status === AssessorStatus::Active && (bool) $assessor->is_active;
        $checks['profil_aktif'] = $profileActive;

        if (! $profileActive) {
            $ineligible[] = 'Status asesor tidak aktif ('.$assessor->statusLabel().').';
        }

        $userActive = (bool) $assessor->user?->is_active;
        $checks['akun_aktif'] = $userActive;

        if (! $assessor->user) {
            $ineligible[] = 'Akun pengguna asesor belum terhubung.';
        } elseif (! $userActive) {
            $ineligible[] = 'Akun pengguna asesor tidak aktif.';
        }

        // B. Kewenangan skema.
        $authority = $assessor->assessorSchemes()
            ->where('scheme_id', $schedule->scheme_id)
            ->where('is_active', true)
            ->first();

        $checks['kewenangan_skema'] = (bool) $authority;

        if (! $authority) {
            $ineligible[] = 'Asesor tidak memiliki kewenangan aktif untuk skema jadwal ini.';
        } elseif ($authority->expires_at && $schedule->assessment_date && $authority->expires_at->lt($schedule->assessment_date)) {
            $checks['kewenangan_skema'] = false;
            $ineligible[] = 'Kewenangan skema asesor kedaluwarsa pada '.$authority->expires_at->format('d-m-Y').'.';
        }

        // C. Masa berlaku sertifikat dan kualifikasi.
        if ($assessor->certificate_expires_at && $schedule->assessment_date && $assessor->certificate_expires_at->lt($schedule->assessment_date)) {
            $checks['sertifikat_asesor'] = false;
            $ineligible[] = 'Sertifikat asesor kedaluwarsa pada '.$assessor->certificate_expires_at->format('d-m-Y').'.';
        } else {
            $checks['sertifikat_asesor'] = true;
        }

        $qualifications = $assessor->qualifications()->where('is_active', true)->get();
        $checks['kualifikasi_aktif'] = $qualifications->isNotEmpty();

        if ($qualifications->isEmpty()) {
            $review[] = 'Belum ada data kualifikasi atau kompetensi aktif untuk asesor ini.';
        } else {
            $expired = $qualifications->filter(
                fn ($qualification) => $qualification->expires_at
                    && $schedule->assessment_date
                    && $qualification->expires_at->lt($schedule->assessment_date)
            );

            if ($expired->isNotEmpty()) {
                $checks['kualifikasi_aktif'] = false;
                $review[] = 'Kualifikasi berikut sudah kedaluwarsa: '.$expired
                    ->map(fn ($qualification) => $qualification->name.' ('.$qualification->expires_at?->format('d-m-Y').')')
                    ->implode(', ').'.';
            }
        }

        // D. Kesesuaian jadwal dan ketersediaan.
        $conflictReasons = $this->conflicts->conflictReasons($schedule, $assessor, $ignore);
        $checks['tidak_bentrok'] = $conflictReasons === [];

        foreach ($conflictReasons as $reason) {
            $ineligible[] = $reason;
        }

        // E. Penugasan ganda dan asesor utama.
        $duplicate = ScheduleAssessor::query()
            ->where('assessment_schedule_id', $schedule->getKey())
            ->where('assessor_id', $assessor->getKey())
            ->whereIn('status', AssessorAssignmentStatus::activeValues())
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->exists();

        $checks['belum_ditugaskan'] = ! $duplicate;

        if ($duplicate) {
            $ineligible[] = 'Asesor sudah memiliki penugasan aktif pada jadwal ini.';
        }

        if ($role === AssessorAssignmentRole::LeadAssessor) {
            $otherLead = ScheduleAssessor::query()
                ->where('assessment_schedule_id', $schedule->getKey())
                ->where('role', AssessorAssignmentRole::LeadAssessor->value)
                ->whereIn('status', AssessorAssignmentStatus::activeValues())
                ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->getKey()))
                ->exists();

            $checks['slot_asesor_utama'] = ! $otherLead;

            if ($otherLead) {
                $ineligible[] = 'Jadwal ini sudah memiliki asesor utama aktif.';
            }
        }

        if ($ineligible !== []) {
            return AssessorEligibilityReport::ineligible($ineligible, $checks);
        }

        if ($review !== []) {
            return AssessorEligibilityReport::needsReview($review, $checks);
        }

        return AssessorEligibilityReport::eligible($checks);
    }

    /**
     * Evaluasi seluruh asesor aktif untuk satu jadwal.
     *
     * @return Collection<int, array{assessor: Assessor, report: AssessorEligibilityReport}>
     */
    public function evaluateCandidates(
        AssessmentSchedule $schedule,
        AssessorAssignmentRole|string $role = AssessorAssignmentRole::MemberAssessor,
    ): Collection {
        return Assessor::query()
            ->with(['user', 'mitra', 'tuk', 'qualifications', 'assessorSchemes'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Assessor $assessor): array => [
                'assessor' => $assessor,
                'report' => $this->evaluate($schedule, $assessor, $role),
            ]);
    }
}
