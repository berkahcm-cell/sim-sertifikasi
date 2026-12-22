<?php

namespace App\Modules\Reports\Queries;

use App\Enums\AssessmentStatus;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Support\ReportFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Laporan pelaksanaan dan hasil asesmen.
 *
 * Status hasil dan rekomendasi asesor ditampilkan terpisah dari keputusan
 * sertifikasi resmi. Rekomendasi di sini tidak pernah dianggap keputusan.
 */
final class AssessmentReportQuery extends AbstractReportQuery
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
        $query = $this->scope->assessments($user)
            ->with([
                'registration:id,registration_number,applicant_id,scheme_id,mitra_id,tuk_id',
                'registration.applicant:id,name',
                'registration.scheme:id,name,code',
                'registration.mitra:id,name',
                'registration.tuk:id,name',
                'applicant:id,name',
                'scheme:id,name,code',
                'assessor:id,name',
                'leadAssessor:id,name',
                'schedule:id,assessment_date,title',
                'resultRecord:id,assessment_execution_id,assessment_id,result_status,assessor_recommendation',
            ])
            ->select([
                'assessments.id',
                'assessments.execution_number',
                'assessments.registration_id',
                'assessments.assessment_schedule_id',
                'assessments.applicant_id',
                'assessments.scheme_id',
                'assessments.assessor_id',
                'assessments.lead_assessor_id',
                'assessments.status',
                'assessments.started_at',
                'assessments.created_at',
            ]);

        $this->applyTimestampPeriod($query, 'COALESCE(assessments.started_at, assessments.created_at)', $filter);

        if ($filter->schemeId !== null) {
            $schemeId = $filter->schemeId;
            $query->where(function (Builder $inner) use ($schemeId): void {
                $inner->where('assessments.scheme_id', $schemeId)
                    ->orWhereHas('registration', fn (Builder $registration): Builder => $registration->where('scheme_id', $schemeId));
            });
        }

        if ($filter->mitraId !== null) {
            $query->whereHas('registration', fn (Builder $registration): Builder => $registration->where('mitra_id', $filter->mitraId));
        }

        if ($filter->tukId !== null) {
            $query->whereHas('registration', fn (Builder $registration): Builder => $registration->where('tuk_id', $filter->tukId));
        }

        if ($filter->assessorId !== null) {
            $assessorId = $filter->assessorId;
            $query->where(function (Builder $inner) use ($assessorId): void {
                $inner->where('assessments.assessor_id', $assessorId)
                    ->orWhere('assessments.lead_assessor_id', $assessorId)
                    ->orWhereHas('schedule.scheduleAssessors', fn (Builder $assignment): Builder => $assignment->where('assessor_id', $assessorId));
            });
        }

        if ($filter->status !== null) {
            $query->where('assessments.status', $filter->status);
        }

        if (($resultStatus = $filter->extraValue('result_status')) !== null) {
            $query->whereHas('resultRecord', fn (Builder $result): Builder => $result->where('result_status', $resultStatus));
        }

        if (($recommendation = $filter->extraValue('recommendation_status')) !== null) {
            $query->whereHas('resultRecord', fn (Builder $result): Builder => $result->where('assessor_recommendation', $recommendation));
        }

        if ($filter->search !== null) {
            $term = '%'.$filter->search.'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('assessments.execution_number', 'ilike', $term)
                    ->orWhereHas('registration', fn (Builder $registration): Builder => $registration->where('registration_number', 'ilike', $term))
                    ->orWhereHas('applicant', fn (Builder $applicant): Builder => $applicant->where('name', 'ilike', $term))
                    ->orWhereHas('registration.applicant', fn (Builder $applicant): Builder => $applicant->where('name', 'ilike', $term));
            });
        }

        return $this->applyOrder($query, 'assessments.id', $filter, 'assessments.id');
    }

    protected function present(Model $row, User $user, ReportFilter $filter): array
    {
        /** @var Assessment $row */
        $status = $this->statusCell($row->status);
        $result = $row->resultRecord;
        $resultStatus = $this->statusCell($result?->result_status);
        $recommendation = $this->statusCell($result?->assessor_recommendation);
        $assessmentDate = $row->schedule?->assessment_date ?? $row->started_at;
        $assessorName = $row->assessor?->name ?? $row->leadAssessor?->name;
        $applicantName = $row->applicant?->name ?? $row->registration?->applicant?->name;
        $schemeName = $row->scheme?->name ?? $row->registration?->scheme?->name;

        $display = [
            'execution_number' => $this->nullableLabel($row->execution_number),
            'registration_number' => $this->nullableLabel($row->registration?->registration_number),
            'applicant_name' => $this->nullableLabel($applicantName),
            'scheme_name' => $this->nullableLabel($schemeName),
            'mitra_name' => $this->nullableLabel($row->registration?->mitra?->name),
            'tuk_name' => $this->nullableLabel($row->registration?->tuk?->name),
            'assessment_date' => ReportFormatter::date($assessmentDate),
            'assessor_name' => $this->nullableLabel($assessorName),
            'status' => $status['display'],
            'result_status' => $result !== null ? $resultStatus['display'] : '-',
            'assessor_recommendation' => $result !== null ? $recommendation['display'] : '-',
        ];

        $raw = [
            'execution_number' => $row->execution_number,
            'registration_number' => $row->registration?->registration_number,
            'applicant_name' => $applicantName,
            'scheme_name' => $schemeName,
            'mitra_name' => $row->registration?->mitra?->name,
            'tuk_name' => $row->registration?->tuk?->name,
            'assessment_date' => $assessmentDate?->toDateString(),
            'assessor_name' => $assessorName,
            'status' => $status['raw'],
            'result_status' => $result !== null ? $resultStatus['raw'] : null,
            'assessor_recommendation' => $result !== null ? $recommendation['raw'] : null,
        ];

        return ReportFormatter::row($display, $raw, [
            'status' => $status['tone'],
            'result_status' => $result !== null ? $resultStatus['tone'] : 'secondary',
            'assessor_recommendation' => $result !== null ? $recommendation['tone'] : 'secondary',
        ]);
    }

    protected function statCards(User $user, ReportFilter $filter): array
    {
        $base = $this->query($user, $filter)->reorder();

        return [
            $this->card('Total Asesmen', ReportFormatter::number((clone $base)->count()), 'bi-clipboard2-check', 'primary'),
            $this->card('Asesmen Selesai', ReportFormatter::number((clone $base)->where('status', AssessmentStatus::Completed->value)->count()), 'bi-check2-circle', 'success'),
            $this->card('Sedang Berjalan', ReportFormatter::number((clone $base)->whereIn('status', self::IN_PROGRESS_STATUSES)->count()), 'bi-hourglass-split', 'warning'),
            $this->card('Dibatalkan / Ditutup', ReportFormatter::number((clone $base)->whereIn('status', [AssessmentStatus::Cancelled->value, AssessmentStatus::Closed->value])->count()), 'bi-x-octagon', 'secondary'),
        ];
    }
}
