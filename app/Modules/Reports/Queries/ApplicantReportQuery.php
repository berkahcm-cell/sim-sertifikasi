<?php

namespace App\Modules\Reports\Queries;

use App\Enums\ApplicantProfileStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Support\ReportFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ApplicantReportQuery extends AbstractReportQuery
{
    protected function query(User $user, ReportFilter $filter): Builder
    {
        $query = $this->scope->applicants($user)
            ->select([
                'applicants.id',
                'applicants.applicant_number',
                'applicants.name',
                'applicants.nik',
                'applicants.email',
                'applicants.phone',
                'applicants.education_level',
                'applicants.occupation',
                'applicants.profile_status',
                'applicants.created_at',
            ]);

        $this->applyTimestampPeriod($query, 'applicants.created_at', $filter);

        if ($filter->schemeId !== null) {
            $query->whereHas('registrations', fn (Builder $registration): Builder => $registration->where('scheme_id', $filter->schemeId));
        }

        if ($filter->mitraId !== null) {
            $query->whereHas('registrations', fn (Builder $registration): Builder => $registration->where('mitra_id', $filter->mitraId));
        }

        if ($filter->tukId !== null) {
            $query->whereHas('registrations', fn (Builder $registration): Builder => $registration->where('tuk_id', $filter->tukId));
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
            $query->where('profile_status', $filter->status);
        }

        if (($education = $filter->extraValue('education')) !== null) {
            $query->where('education_level', $education);
        }

        if (($occupation = $filter->extraValue('occupation')) !== null) {
            $query->where('occupation', 'ilike', '%'.$occupation.'%');
        }

        if ($filter->search !== null) {
            $term = '%'.$filter->search.'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('name', 'ilike', $term)
                    ->orWhere('applicant_number', 'ilike', $term)
                    ->orWhere('email', 'ilike', $term)
                    ->orWhere('nik', 'ilike', $term);
            });
        }

        $sort = match ($filter->sort) {
            'name' => 'applicants.name',
            'applicant_number' => 'applicants.applicant_number',
            'profile_status' => 'applicants.profile_status',
            default => 'applicants.created_at',
        };

        return $this->applyOrder($query, $sort, $filter, 'applicants.id');
    }

    protected function present(Model $row, User $user, ReportFilter $filter): array
    {
        /** @var Applicant $row */
        $status = $this->statusCell($row->profile_status);
        $maskedNik = $this->maskNik($row->nik);

        $display = [
            'applicant_number' => $this->nullableLabel($row->applicant_number),
            'name' => $this->nullableLabel($row->name),
            'nik' => $maskedNik,
            'email' => $this->nullableLabel($row->email),
            'phone' => $this->nullableLabel($row->phone),
            'education_level' => $this->nullableLabel($row->education_level),
            'occupation' => $this->nullableLabel($row->occupation),
            'profile_status' => $status['display'],
            'created_at' => ReportFormatter::date($row->created_at),
        ];

        $raw = [
            'applicant_number' => $row->applicant_number,
            'name' => $row->name,
            'nik' => $maskedNik,
            'email' => $row->email,
            'phone' => $row->phone,
            'education_level' => $row->education_level,
            'occupation' => $row->occupation,
            'profile_status' => $status['raw'],
            'created_at' => $row->created_at?->toDateString(),
        ];

        return ReportFormatter::row($display, $raw, ['profile_status' => $status['tone']]);
    }

    protected function statCards(User $user, ReportFilter $filter): array
    {
        $base = $this->query($user, $filter)->reorder();

        return [
            $this->card('Total Asesi', ReportFormatter::number((clone $base)->count()), 'bi-people', 'primary'),
            $this->card('Profil Terverifikasi', ReportFormatter::number((clone $base)->where('profile_status', ApplicantProfileStatus::Verified->value)->count()), 'bi-patch-check', 'success'),
            $this->card('Profil Lengkap', ReportFormatter::number((clone $base)->whereIn('profile_status', [ApplicantProfileStatus::Complete->value, ApplicantProfileStatus::Verified->value])->count()), 'bi-person-check', 'info'),
            $this->card('Perlu Revisi', ReportFormatter::number((clone $base)->where('profile_status', ApplicantProfileStatus::NeedsRevision->value)->count()), 'bi-exclamation-triangle', 'warning'),
        ];
    }
}
