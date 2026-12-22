<?php

namespace App\Modules\Reports\Queries;

use App\Enums\AssessmentStatus;
use App\Enums\AssessorAssignmentStatus;
use App\Enums\AssessorRecommendationStatus;
use App\Enums\AssessorStatus;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Support\ReportFormatter;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class AssessorReportQuery extends AbstractReportQuery
{
    private const IN_PROGRESS_STATUSES = [
        AssessmentStatus::Preparation->value,
        AssessmentStatus::InProgress->value,
        AssessmentStatus::Documentation->value,
        AssessmentStatus::Submitted->value,
        AssessmentStatus::ReturnedForCorrection->value,
        AssessmentStatus::Reviewed->value,
    ];

    protected function query(User $user, ReportFilter $filter): Builder
    {
        $from = $filter->fromStart()->format('Y-m-d H:i:s');
        $to = $filter->toEnd()->format('Y-m-d H:i:s');
        $assignmentStatus = $filter->extraValue('assignment_status');

        $query = $this->scope->assessors($user)
            ->with(['schemes' => function ($schemes): void {
                $schemes->wherePivot('is_active', true)->orderBy('schemes.name');
            }])
            ->select([
                'assessors.id',
                'assessors.user_id',
                'assessors.mitra_id',
                'assessors.tuk_id',
                'assessors.registration_number',
                'assessors.name',
                'assessors.email',
                'assessors.status',
            ])
            ->addSelect([
                'assignments_count' => ScheduleAssessor::query()
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('schedule_assessors.assessor_id', 'assessors.id')
                    ->whereRaw('COALESCE(schedule_assessors.assigned_at, schedule_assessors.created_at) BETWEEN ? AND ?', [$from, $to])
                    ->when($assignmentStatus !== null, fn (Builder $assignment): Builder => $assignment->where('schedule_assessors.status', $assignmentStatus)),
                'completed_assessments_count' => Assessment::query()
                    ->selectRaw('COUNT(*)')
                    ->where('assessments.status', AssessmentStatus::Completed->value)
                    ->whereRaw('COALESCE(assessments.started_at, assessments.created_at) BETWEEN ? AND ?', [$from, $to])
                    ->where(function (Builder $inner): void {
                        $inner->whereColumn('assessments.assessor_id', 'assessors.id')
                            ->orWhereColumn('assessments.lead_assessor_id', 'assessors.id');
                    }),
                'in_progress_assessments_count' => Assessment::query()
                    ->selectRaw('COUNT(*)')
                    ->whereIn('assessments.status', self::IN_PROGRESS_STATUSES)
                    ->whereRaw('COALESCE(assessments.started_at, assessments.created_at) BETWEEN ? AND ?', [$from, $to])
                    ->where(function (Builder $inner): void {
                        $inner->whereColumn('assessments.assessor_id', 'assessors.id')
                            ->orWhereColumn('assessments.lead_assessor_id', 'assessors.id');
                    }),
                'cancelled_assignments_count' => ScheduleAssessor::query()
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('schedule_assessors.assessor_id', 'assessors.id')
                    ->where('schedule_assessors.status', AssessorAssignmentStatus::Cancelled->value)
                    ->whereRaw('COALESCE(schedule_assessors.assigned_at, schedule_assessors.created_at) BETWEEN ? AND ?', [$from, $to]),
                'competent_recommendations_count' => $this->recommendationSubquery(AssessorRecommendationStatus::Competent, $from, $to),
                'not_yet_competent_recommendations_count' => $this->recommendationSubquery(AssessorRecommendationStatus::NotYetCompetent, $from, $to),
            ]);

        if ($filter->assessorId !== null) {
            $query->whereKey($filter->assessorId);
        }

        if ($filter->mitraId !== null) {
            $query->where('assessors.mitra_id', $filter->mitraId);
        }

        if ($filter->tukId !== null) {
            $query->where('assessors.tuk_id', $filter->tukId);
        }

        if ($filter->schemeId !== null) {
            $query->whereHas('assessorSchemes', function (Builder $assignment) use ($filter): void {
                $assignment->where('assessor_schemes.scheme_id', $filter->schemeId)
                    ->where('assessor_schemes.is_active', true);
            });
        }

        if ($assignmentStatus !== null) {
            $query->whereExists(function ($exists) use ($assignmentStatus, $from, $to): void {
                $exists->selectRaw('1')
                    ->from('schedule_assessors')
                    ->whereColumn('schedule_assessors.assessor_id', 'assessors.id')
                    ->where('schedule_assessors.status', $assignmentStatus)
                    ->whereRaw('COALESCE(schedule_assessors.assigned_at, schedule_assessors.created_at) BETWEEN ? AND ?', [$from, $to]);
            });
        }

        if ($filter->status !== null) {
            $query->where('assessors.status', $filter->status);
        }

        if ($filter->search !== null) {
            $term = '%'.$filter->search.'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('assessors.name', 'ilike', $term)
                    ->orWhere('assessors.registration_number', 'ilike', $term)
                    ->orWhere('assessors.email', 'ilike', $term);
            });
        }

        $sort = match ($filter->sort) {
            'registration_number' => 'assessors.registration_number',
            'status' => 'assessors.status',
            default => 'assessors.name',
        };

        return $this->applyOrder($query, $sort, $filter, 'assessors.id');
    }

    private function recommendationSubquery(AssessorRecommendationStatus $recommendation, string $from, string $to): Builder
    {
        return AssessmentResult::query()
            ->selectRaw('COUNT(*)')
            ->where('assessment_results.assessor_recommendation', $recommendation->value)
            ->whereRaw('COALESCE(assessment_results.submitted_at, assessment_results.created_at) BETWEEN ? AND ?', [$from, $to])
            ->where(function (Builder $inner): void {
                $inner->whereColumn('assessment_results.lead_assessor_id', 'assessors.id')
                    ->orWhereIn('assessment_results.assessment_execution_id', function ($sub): void {
                        $sub->select('assessments.id')
                            ->from('assessments')
                            ->where(function ($assessment): void {
                                $assessment->whereColumn('assessments.assessor_id', 'assessors.id')
                                    ->orWhereColumn('assessments.lead_assessor_id', 'assessors.id');
                            });
                    })
                    ->orWhereIn('assessment_results.assessment_id', function ($sub): void {
                        $sub->select('assessments.id')
                            ->from('assessments')
                            ->where(function ($assessment): void {
                                $assessment->whereColumn('assessments.assessor_id', 'assessors.id')
                                    ->orWhereColumn('assessments.lead_assessor_id', 'assessors.id');
                            });
                    });
            });
    }

    protected function present(Model $row, User $user, ReportFilter $filter): array
    {
        /** @var Assessor $row */
        $status = $this->statusCell($row->status);
        $schemes = $row->schemes->pluck('name')->filter()->implode(', ');
        $schemes = $schemes !== '' ? $schemes : '-';
        $assignments = (int) ($row->assignments_count ?? 0);
        $completed = (int) ($row->completed_assessments_count ?? 0);
        $inProgress = (int) ($row->in_progress_assessments_count ?? 0);
        $cancelled = (int) ($row->cancelled_assignments_count ?? 0);
        $competent = (int) ($row->competent_recommendations_count ?? 0);
        $notYetCompetent = (int) ($row->not_yet_competent_recommendations_count ?? 0);

        $display = [
            'name' => $this->nullableLabel($row->name),
            'registration_number' => $this->nullableLabel($row->registration_number),
            'status' => $status['display'],
            'schemes_mastered' => $schemes,
            'assignments_count' => ReportFormatter::number($assignments),
            'completed_assessments_count' => ReportFormatter::number($completed),
            'in_progress_assessments_count' => ReportFormatter::number($inProgress),
            'cancelled_assignments_count' => ReportFormatter::number($cancelled),
            'competent_recommendations_count' => ReportFormatter::number($competent),
            'not_yet_competent_recommendations_count' => ReportFormatter::number($notYetCompetent),
        ];

        $raw = [
            'name' => $row->name,
            'registration_number' => $row->registration_number,
            'status' => $status['raw'],
            'schemes_mastered' => $schemes,
            'assignments_count' => $assignments,
            'completed_assessments_count' => $completed,
            'in_progress_assessments_count' => $inProgress,
            'cancelled_assignments_count' => $cancelled,
            'competent_recommendations_count' => $competent,
            'not_yet_competent_recommendations_count' => $notYetCompetent,
        ];

        return ReportFormatter::row($display, $raw, ['status' => $status['tone']]);
    }

    protected function statCards(User $user, ReportFilter $filter): array
    {
        $base = $this->query($user, $filter)->reorder();
        $from = $filter->fromStart()->format('Y-m-d H:i:s');
        $to = $filter->toEnd()->format('Y-m-d H:i:s');
        $assignmentStatus = $filter->extraValue('assignment_status');

        $assignments = ScheduleAssessor::query()
            ->whereIn('assessor_id', (clone $base)->select('assessors.id'))
            ->whereRaw('COALESCE(schedule_assessors.assigned_at, schedule_assessors.created_at) BETWEEN ? AND ?', [$from, $to])
            ->when($assignmentStatus !== null, fn (Builder $assignment): Builder => $assignment->where('status', $assignmentStatus))
            ->count();

        $completed = Assessment::query()
            ->where('status', AssessmentStatus::Completed->value)
            ->whereRaw('COALESCE(assessments.started_at, assessments.created_at) BETWEEN ? AND ?', [$from, $to])
            ->where(function (Builder $inner) use ($base): void {
                $inner->whereIn('assessor_id', (clone $base)->select('assessors.id'))
                    ->orWhereIn('lead_assessor_id', (clone $base)->select('assessors.id'));
            })
            ->count();

        return [
            $this->card('Total Asesor', ReportFormatter::number((clone $base)->count()), 'bi-person-badge', 'primary'),
            $this->card('Asesor Aktif', ReportFormatter::number((clone $base)->where('status', AssessorStatus::Active->value)->count()), 'bi-check2-circle', 'success'),
            $this->card('Total Penugasan', ReportFormatter::number($assignments), 'bi-calendar-check', 'info'),
            $this->card('Asesmen Selesai', ReportFormatter::number($completed), 'bi-clipboard2-check', 'warning'),
        ];
    }
}
