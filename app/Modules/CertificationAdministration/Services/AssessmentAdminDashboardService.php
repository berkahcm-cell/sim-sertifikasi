<?php

namespace App\Modules\CertificationAdministration\Services;

use App\Enums\ScheduleApplicantStatus;
use App\Models\User;
use App\Modules\CertificationAdministration\Support\DocumentStatus;
use App\Modules\CertificationAdministration\Support\MinuteStatus;
use App\Modules\Scheduling\Models\AttendanceRecord;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class AssessmentAdminDashboardService
{
    public function __construct(private readonly AssessmentAdminScopeService $scope) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{metrics: array<string, int>, schedulesToday: Collection, schedulesUpcoming: Collection, documentStatus: array<string, int>, periodLabel: string}
     */
    public function data(User $user, array $filters): array
    {
        $today = $this->scope->today();
        $base = $this->scope->applyScheduleFilters($this->scope->schedules($user), [...$filters, 'date_from' => null, 'date_to' => null]);
        $filtered = $this->scope->applyScheduleFilters(clone $base, $filters);

        $schedulesToday = (clone $base)->whereDate('assessment_date', $today->toDateString())->with(['scheme', 'tuk', 'mitra'])->orderBy('start_time')->limit(10)->get();
        $schedulesUpcoming = (clone $base)->whereDate('assessment_date', '>', $today->toDateString())->with(['scheme', 'tuk', 'mitra'])->orderBy('assessment_date')->orderBy('start_time')->limit(10)->get();

        $filteredIds = (clone $filtered)->select('id');

        $registeredApplicants = ScheduleApplicant::query()
            ->whereIn('assessment_schedule_id', $filteredIds)
            ->whereIn('status', ScheduleApplicantStatus::occupyingValues());

        $registered = (clone $registeredApplicants)->count();
        $unconfirmed = (clone $registeredApplicants)
            ->whereIn('status', [ScheduleApplicantStatus::Registered->value, ScheduleApplicantStatus::Scheduled->value])
            ->count();

        $attendance = AttendanceRecord::query()
            ->whereIn('assessment_schedule_id', $filtered->clone()->select('id'))
            ->whereIn('status', ['present', 'late']);
        $present = (clone $attendance)->count();

        // Tambahan kehadiran dari status peserta lama bila belum ada record kehadiran.
        $legacyAttended = ScheduleApplicant::query()
            ->whereIn('assessment_schedule_id', $filtered->clone()->select('id'))
            ->where('status', ScheduleApplicantStatus::Attended->value)
            ->whereNotIn('registration_id', AttendanceRecord::query()
                ->whereIn('assessment_schedule_id', $filtered->clone()->select('id'))
                ->select('registration_id'))
            ->count();
        $present += $legacyAttended;

        $validAssignments = ScheduleAssessor::query()
            ->whereIn('assessment_schedule_id', $filtered->clone()->select('id'))
            ->whereIn('status', $this->scope->validAssignmentStatuses());

        $assignees = (clone $validAssignments)->distinct('assessor_id')->count('assessor_id');

        $minutesMissing = (clone $filtered)->whereDoesntHave('minutes', fn (Builder $q) => $q->where('status', MinuteStatus::Final->value))->count();

        $documents = $this->scope->documents($user);
        $documents = $this->scope->applyPeriod($documents, $filters, 'created_at');
        $documents = $this->documentsFilter($documents, $filters);

        $docsUnprinted = (clone $documents)->where('print_count', 0)->whereNotIn('status', [DocumentStatus::Final->value, DocumentStatus::Archived->value, DocumentStatus::Superseded->value])->count();
        $docsWaiting = (clone $documents)->whereIn('status', [DocumentStatus::Draft->value, DocumentStatus::UnderReview->value])->count();
        $docsFinal = (clone $documents)->where('status', DocumentStatus::Final->value)->count();

        $statusCounts = [];
        foreach (DocumentStatus::values() as $status) {
            $statusCounts[$status] = (clone $documents)->where('status', $status)->count();
        }

        return [
            'metrics' => [
                'jadwal_hari_ini' => (clone $base)->whereDate('assessment_date', $today->toDateString())->count(),
                'jadwal_mendatang' => (clone $base)->whereDate('assessment_date', '>', $today->toDateString())->count(),
                'asesi_terdaftar' => $registered,
                'asesi_hadir' => $present,
                'asesi_belum_konfirmasi' => $unconfirmed,
                'asesor_bertugas' => $assignees,
                'berita_acara_belum_dibuat' => $minutesMissing,
                'dokumen_belum_dicetak' => $docsUnprinted,
                'dokumen_menunggu_review' => $docsWaiting,
                'dokumen_final' => $docsFinal,
            ],
            'schedulesToday' => $schedulesToday,
            'schedulesUpcoming' => $schedulesUpcoming,
            'documentStatus' => $statusCounts,
            'periodLabel' => ($filters['date_from'] ?? '-').' s.d. '.($filters['date_to'] ?? '-'),
        ];
    }

    /** @param array<string, mixed> $filters */
    private function documentsFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['scheme_id'] ?? null, fn (Builder $q, $id) => $q->where('scheme_id', $id))
            ->when($filters['tuk_id'] ?? null, fn (Builder $q, $id) => $q->where('tuk_id', $id))
            ->when($filters['assessor_id'] ?? null, fn (Builder $q, $id) => $q->where('assessor_id', $id));
    }
}
