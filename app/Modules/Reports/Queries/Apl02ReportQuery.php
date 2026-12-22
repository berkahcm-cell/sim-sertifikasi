<?php

namespace App\Modules\Reports\Queries;

use App\Enums\Apl02Status;
use App\Models\User;
use App\Modules\Registration\Models\Apl02Answer;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Support\ReportFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class Apl02ReportQuery extends AbstractReportQuery
{
    protected function query(User $user, ReportFilter $filter): Builder
    {
        $query = $this->scope->apl02Forms($user)
            ->with([
                'registration:id,registration_number,scheme_id,applicant_id',
                'registration.scheme:id,name,code',
                'registration.applicant:id,name',
                'applicant:id,name',
            ])
            ->select([
                'apl02_forms.id',
                'apl02_forms.registration_id',
                'apl02_forms.applicant_id',
                'apl02_forms.form_number',
                'apl02_forms.status',
                'apl02_forms.submitted_at',
                'apl02_forms.created_at',
            ])
            ->withCount([
                'answers as k_count' => fn (Builder $answers): Builder => $answers->where('self_assessment', 'K'),
                'answers as bk_count' => fn (Builder $answers): Builder => $answers->where('self_assessment', 'BK'),
                'answers as unanswered_count' => fn (Builder $answers): Builder => $answers->where(function (Builder $inner): void {
                    $inner->whereNull('self_assessment')->orWhereNotIn('self_assessment', ['K', 'BK']);
                }),
            ]);

        $this->applyTimestampPeriod($query, 'COALESCE(apl02_forms.submitted_at, apl02_forms.created_at)', $filter);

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
            $query->where('apl02_forms.status', $filter->status);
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

        return $query->orderBy('apl02_forms.id', $direction);
    }

    protected function present(Model $row, User $user, ReportFilter $filter): array
    {
        /** @var Apl02Form $row */
        $status = $this->statusCell($row->status);
        $applicantName = $row->applicant?->name ?? $row->registration?->applicant?->name;
        $formNumber = $row->form_number ?: 'Belum bernomor';
        $kCount = (int) ($row->k_count ?? 0);
        $bkCount = (int) ($row->bk_count ?? 0);
        $unanswered = (int) ($row->unanswered_count ?? 0);

        $display = [
            'form_number' => $formNumber,
            'registration_number' => $this->nullableLabel($row->registration?->registration_number),
            'applicant_name' => $this->nullableLabel($applicantName),
            'scheme_name' => $this->nullableLabel($row->registration?->scheme?->name),
            'status' => $status['display'],
            'submitted_at' => ReportFormatter::date($row->submitted_at),
            'k_count' => ReportFormatter::number($kCount),
            'bk_count' => ReportFormatter::number($bkCount),
            'unanswered_count' => ReportFormatter::number($unanswered),
        ];

        $raw = [
            'form_number' => $row->form_number,
            'registration_number' => $row->registration?->registration_number,
            'applicant_name' => $applicantName,
            'scheme_name' => $row->registration?->scheme?->name,
            'status' => $status['raw'],
            'submitted_at' => $row->submitted_at?->toDateString(),
            'k_count' => $kCount,
            'bk_count' => $bkCount,
            'unanswered_count' => $unanswered,
        ];

        return ReportFormatter::row($display, $raw, ['status' => $status['tone']]);
    }

    protected function statCards(User $user, ReportFilter $filter): array
    {
        $base = $this->query($user, $filter)->reorder();
        $formIds = (clone $base)->select('apl02_forms.id');
        $kTotal = (int) Apl02Answer::query()->whereIn('apl02_form_id', $formIds)->where('self_assessment', 'K')->count();
        $bkTotal = (int) Apl02Answer::query()
            ->whereIn('apl02_form_id', (clone $base)->select('apl02_forms.id'))
            ->where('self_assessment', 'BK')
            ->count();

        return [
            $this->card('Total Formulir APL-02', ReportFormatter::number((clone $base)->count()), 'bi-file-earmark-check', 'primary'),
            $this->card('Diterima Administratif', ReportFormatter::number((clone $base)->where('status', Apl02Status::Accepted->value)->count()), 'bi-check2-circle', 'success'),
            $this->card('Jawaban K (Mandiri)', ReportFormatter::number($kTotal), 'bi-hand-thumbs-up', 'info'),
            $this->card('Jawaban BK (Mandiri)', ReportFormatter::number($bkTotal), 'bi-hand-thumbs-down', 'warning'),
        ];
    }
}
