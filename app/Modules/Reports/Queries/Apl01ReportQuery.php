<?php

namespace App\Modules\Reports\Queries;

use App\Enums\FormStatus;
use App\Models\User;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Support\ReportFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class Apl01ReportQuery extends AbstractReportQuery
{
    protected function query(User $user, ReportFilter $filter): Builder
    {
        $query = $this->scope->apl01Forms($user)
            ->with([
                'registration:id,registration_number,scheme_id,applicant_id',
                'registration.scheme:id,name,code',
                'registration.applicant:id,name',
                'applicant:id,name',
            ])
            ->select([
                'apl01_forms.id',
                'apl01_forms.registration_id',
                'apl01_forms.applicant_id',
                'apl01_forms.form_number',
                'apl01_forms.purpose',
                'apl01_forms.status',
                'apl01_forms.submitted_at',
                'apl01_forms.reviewed_at',
                'apl01_forms.created_at',
            ])
            ->withCount(['currentDocuments as documents_count']);

        $this->applyTimestampPeriod($query, 'COALESCE(apl01_forms.submitted_at, apl01_forms.created_at)', $filter);

        if ($filter->schemeId !== null) {
            $query->whereHas('registration', fn (Builder $registration): Builder => $registration->where('scheme_id', $filter->schemeId));
        }

        if ($filter->mitraId !== null) {
            $query->whereHas('registration', fn (Builder $registration): Builder => $registration->where('mitra_id', $filter->mitraId));
        }

        if ($filter->tukId !== null) {
            $query->whereHas('registration', fn (Builder $registration): Builder => $registration->where('tuk_id', $filter->tukId));
        }

        if ($filter->assessorId !== null) {
            $assessorId = $filter->assessorId;
            $query->whereHas('registration', function (Builder $registration) use ($assessorId): void {
                $registration->whereHas('assessments', function (Builder $assessment) use ($assessorId): void {
                    $assessment->where('assessor_id', $assessorId)->orWhere('lead_assessor_id', $assessorId);
                })->orWhereHas('scheduleApplicants.schedule.scheduleAssessors', fn (Builder $assignment): Builder => $assignment->where('assessor_id', $assessorId));
            });
        }

        if ($filter->status !== null) {
            if ($filter->status === FormStatus::Verified->value) {
                $query->whereIn('apl01_forms.status', [FormStatus::Verified->value, FormStatus::Approved->value]);
            } else {
                $query->where('apl01_forms.status', $filter->status);
            }
        }

        if ($filter->search !== null) {
            $term = '%'.$filter->search.'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('form_number', 'ilike', $term)
                    ->orWhereHas('registration', fn (Builder $registration): Builder => $registration->where('registration_number', 'ilike', $term))
                    ->orWhereHas('applicant', fn (Builder $applicant): Builder => $applicant->where('name', 'ilike', $term))
                    ->orWhereHas('registration.applicant', fn (Builder $applicant): Builder => $applicant->where('name', 'ilike', $term));
            });
        }

        $direction = strtolower($filter->direction) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy('apl01_forms.id', $direction);
    }

    protected function present(Model $row, User $user, ReportFilter $filter): array
    {
        /** @var Apl01Form $row */
        $status = $this->statusCell($row->status);
        $applicantName = $row->applicant?->name ?? $row->registration?->applicant?->name;
        $formNumber = $row->form_number ?: 'Belum bernomor';

        $display = [
            'form_number' => $formNumber,
            'registration_number' => $this->nullableLabel($row->registration?->registration_number),
            'applicant_name' => $this->nullableLabel($applicantName),
            'scheme_name' => $this->nullableLabel($row->registration?->scheme?->name),
            'purpose' => $row->purposeLabel(),
            'status' => $status['display'],
            'documents_count' => ReportFormatter::number((int) ($row->documents_count ?? 0)),
            'submitted_at' => ReportFormatter::date($row->submitted_at),
            'reviewed_at' => ReportFormatter::date($row->reviewed_at),
        ];

        $raw = [
            'form_number' => $row->form_number,
            'registration_number' => $row->registration?->registration_number,
            'applicant_name' => $applicantName,
            'scheme_name' => $row->registration?->scheme?->name,
            'purpose' => $row->purpose,
            'status' => $status['raw'],
            'documents_count' => (int) ($row->documents_count ?? 0),
            'submitted_at' => $row->submitted_at?->toDateString(),
            'reviewed_at' => $row->reviewed_at?->toDateString(),
        ];

        return ReportFormatter::row($display, $raw, ['status' => $status['tone']]);
    }

    protected function statCards(User $user, ReportFilter $filter): array
    {
        $base = $this->query($user, $filter)->reorder();

        return [
            $this->card('Total Formulir APL-01', ReportFormatter::number((clone $base)->count()), 'bi-file-earmark-text', 'primary'),
            $this->card('Terverifikasi', ReportFormatter::number((clone $base)->whereIn('status', [FormStatus::Verified->value, FormStatus::Approved->value])->count()), 'bi-patch-check', 'success'),
            $this->card('Menunggu Verifikasi', ReportFormatter::number((clone $base)->whereIn('status', [FormStatus::Submitted->value, FormStatus::UnderReview->value])->count()), 'bi-hourglass-split', 'warning'),
            $this->card('Perlu Revisi / Ditolak', ReportFormatter::number((clone $base)->whereIn('status', [FormStatus::Revision->value, FormStatus::Rejected->value])->count()), 'bi-exclamation-octagon', 'danger'),
        ];
    }
}
