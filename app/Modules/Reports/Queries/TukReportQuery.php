<?php

namespace App\Modules\Reports\Queries;

use App\Enums\AssessmentStatus;
use App\Enums\TukStatus;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Registration\Models\Registration;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Support\ReportFormatter;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\TUKManagement\Models\Tuk;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class TukReportQuery extends AbstractReportQuery
{
    protected function query(User $user, ReportFilter $filter): Builder
    {
        $from = $filter->fromDate();
        $to = $filter->toDate();
        $schemeId = $filter->schemeId;

        $query = $this->scope->tuks($user)
            ->with('mitra:id,name')
            ->select([
                'tuks.id',
                'tuks.mitra_id',
                'tuks.code',
                'tuks.name',
                'tuks.type',
                'tuks.city',
                'tuks.province',
                'tuks.status',
                'tuks.capacity',
                'tuks.valid_from',
                'tuks.created_at',
            ])
            ->addSelect([
                'schedules_count' => AssessmentSchedule::query()
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('assessment_schedules.tuk_id', 'tuks.id')
                    ->whereBetween('assessment_schedules.assessment_date', [$from, $to])
                    ->when($schemeId !== null, fn (Builder $schedule): Builder => $schedule->where('assessment_schedules.scheme_id', $schemeId)),
                'applicants_count' => Registration::query()
                    ->selectRaw('COUNT(DISTINCT registrations.applicant_id)')
                    ->whereColumn('registrations.tuk_id', 'tuks.id')
                    ->whereRaw('COALESCE(registrations.registered_at, registrations.created_at) BETWEEN ? AND ?', [$from.' 00:00:00', $to.' 23:59:59'])
                    ->when($schemeId !== null, fn (Builder $registration): Builder => $registration->where('registrations.scheme_id', $schemeId)),
                'completed_assessments_count' => Assessment::query()
                    ->selectRaw('COUNT(*)')
                    ->where('assessments.status', AssessmentStatus::Completed->value)
                    ->whereRaw('COALESCE(assessments.started_at, assessments.created_at) BETWEEN ? AND ?', [$from.' 00:00:00', $to.' 23:59:59'])
                    ->whereHas('registration', function (Builder $registration) use ($schemeId): void {
                        $registration->whereColumn('registrations.tuk_id', 'tuks.id');
                        if ($schemeId !== null) {
                            $registration->where('registrations.scheme_id', $schemeId);
                        }
                    }),
            ]);

        $this->applyDatePeriod($query, 'COALESCE(tuks.valid_from, tuks.created_at::date)', $filter);

        if ($filter->tukId !== null) {
            $query->whereKey($filter->tukId);
        }

        if ($filter->mitraId !== null) {
            $query->where('tuks.mitra_id', $filter->mitraId);
        }

        if ($filter->schemeId !== null) {
            $query->whereHas('registrations', fn (Builder $registration): Builder => $registration->where('registrations.scheme_id', $filter->schemeId));
        }

        if ($filter->assessorId !== null) {
            $assessorId = $filter->assessorId;
            $query->whereHas('registrations', function (Builder $registration) use ($assessorId): void {
                $registration->whereHas('assessments', function (Builder $assessment) use ($assessorId): void {
                    $assessment->where('assessor_id', $assessorId)->orWhere('lead_assessor_id', $assessorId);
                })->orWhereHas('scheduleApplicants.schedule.scheduleAssessors', fn (Builder $assignment): Builder => $assignment->where('assessor_id', $assessorId));
            });
        }

        if ($filter->status !== null) {
            $query->where('tuks.status', $filter->status);
        }

        if ($filter->search !== null) {
            $term = '%'.$filter->search.'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('tuks.name', 'ilike', $term)
                    ->orWhere('tuks.code', 'ilike', $term)
                    ->orWhere('tuks.city', 'ilike', $term);
            });
        }

        $sort = match ($filter->sort) {
            'code' => 'tuks.code',
            default => 'tuks.name',
        };

        return $this->applyOrder($query, $sort, $filter, 'tuks.id');
    }

    protected function present(Model $row, User $user, ReportFilter $filter): array
    {
        /** @var Tuk $row */
        $status = $this->statusCell($row->status);
        $capacity = (int) ($row->capacity ?? 0);
        $schedules = (int) ($row->schedules_count ?? 0);
        $applicants = (int) ($row->applicants_count ?? 0);
        $completed = (int) ($row->completed_assessments_count ?? 0);

        $display = [
            'code' => $this->nullableLabel($row->code),
            'name' => $this->nullableLabel($row->name),
            'mitra_name' => $this->nullableLabel($row->mitra?->name),
            'type' => $this->nullableLabel($row->type),
            'city' => $this->nullableLabel($row->city),
            'province' => $this->nullableLabel($row->province),
            'status' => $status['display'],
            'capacity' => ReportFormatter::number($capacity),
            'schedules_count' => ReportFormatter::number($schedules),
            'applicants_count' => ReportFormatter::number($applicants),
            'completed_assessments_count' => ReportFormatter::number($completed),
        ];

        $raw = [
            'code' => $row->code,
            'name' => $row->name,
            'mitra_name' => $row->mitra?->name,
            'type' => $row->type,
            'city' => $row->city,
            'province' => $row->province,
            'status' => $status['raw'],
            'capacity' => $capacity,
            'schedules_count' => $schedules,
            'applicants_count' => $applicants,
            'completed_assessments_count' => $completed,
        ];

        return ReportFormatter::row($display, $raw, ['status' => $status['tone']]);
    }

    protected function statCards(User $user, ReportFilter $filter): array
    {
        $base = $this->query($user, $filter)->reorder();

        return [
            $this->card('Total TUK', ReportFormatter::number((clone $base)->count()), 'bi-geo-alt', 'primary'),
            $this->card('TUK Aktif', ReportFormatter::number((clone $base)->where('status', TukStatus::Active->value)->count()), 'bi-check2-circle', 'success'),
            $this->card('Menunggu Verifikasi', ReportFormatter::number((clone $base)->where('status', TukStatus::PendingVerification->value)->count()), 'bi-hourglass-split', 'warning'),
            $this->card('Total Kapasitas', ReportFormatter::number((clone $base)->sum('tuks.capacity')), 'bi-people', 'info'),
        ];
    }
}
