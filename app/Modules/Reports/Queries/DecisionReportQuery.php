<?php

namespace App\Modules\Reports\Queries;

use App\Enums\CertificationDecisionStatus;
use App\Models\User;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Support\ReportFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Laporan keputusan sertifikasi resmi.
 *
 * Hanya keputusan berlaku (is_current) yang ditampilkan. Statistik keputusan
 * final hanya menghitung keputusan berlaku berstatus kompeten atau belum
 * kompeten; draf, proses review, ditunda, dan dibatalkan tidak dihitung final.
 */
final class DecisionReportQuery extends AbstractReportQuery
{
    protected function query(User $user, ReportFilter $filter): Builder
    {
        $query = $this->scope->certificationDecisions($user)
            ->with([
                'registration:id,registration_number,applicant_id,scheme_id,mitra_id,tuk_id',
                'registration.applicant:id,name',
                'registration.scheme:id,name,code',
                'applicant:id,name',
                'scheme:id,name,code',
                'decider:id,name',
                'assessment:id,execution_number',
                'assessmentExecution:id,execution_number',
                'assessmentResult:id,result_number',
            ])
            ->select([
                'certification_decisions.id',
                'certification_decisions.registration_id',
                'certification_decisions.assessment_id',
                'certification_decisions.assessment_execution_id',
                'certification_decisions.assessment_result_id',
                'certification_decisions.applicant_id',
                'certification_decisions.scheme_id',
                'certification_decisions.mitra_id',
                'certification_decisions.tuk_id',
                'certification_decisions.decision_number',
                'certification_decisions.status',
                'certification_decisions.decision_status',
                'certification_decisions.decision_reason',
                'certification_decisions.decision_notes',
                'certification_decisions.notes',
                'certification_decisions.decided_by',
                'certification_decisions.decided_by_name',
                'certification_decisions.decided_at',
                'certification_decisions.version_number',
                'certification_decisions.is_current',
                'certification_decisions.created_at',
            ])
            ->where('certification_decisions.is_current', true);

        $this->applyTimestampPeriod($query, 'COALESCE(certification_decisions.decided_at, certification_decisions.created_at)', $filter);

        if ($filter->schemeId !== null) {
            $schemeId = $filter->schemeId;
            $query->where(function (Builder $inner) use ($schemeId): void {
                $inner->where('certification_decisions.scheme_id', $schemeId)
                    ->orWhereHas('registration', fn (Builder $registration): Builder => $registration->where('scheme_id', $schemeId));
            });
        }

        if ($filter->mitraId !== null) {
            $mitraId = $filter->mitraId;
            $query->where(function (Builder $inner) use ($mitraId): void {
                $inner->where('certification_decisions.mitra_id', $mitraId)
                    ->orWhereHas('registration', fn (Builder $registration): Builder => $registration->where('mitra_id', $mitraId));
            });
        }

        if ($filter->tukId !== null) {
            $tukId = $filter->tukId;
            $query->where(function (Builder $inner) use ($tukId): void {
                $inner->where('certification_decisions.tuk_id', $tukId)
                    ->orWhereHas('registration', fn (Builder $registration): Builder => $registration->where('tuk_id', $tukId));
            });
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
            $query->where('certification_decisions.decision_status', $filter->status);
        }

        if ($filter->search !== null) {
            $term = '%'.$filter->search.'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('certification_decisions.decision_number', 'ilike', $term)
                    ->orWhereHas('registration', fn (Builder $registration): Builder => $registration->where('registration_number', 'ilike', $term))
                    ->orWhereHas('applicant', fn (Builder $applicant): Builder => $applicant->where('name', 'ilike', $term))
                    ->orWhereHas('registration.applicant', fn (Builder $applicant): Builder => $applicant->where('name', 'ilike', $term));
            });
        }

        $sort = match ($filter->sort) {
            'decision_number' => 'certification_decisions.decision_number',
            'decision_status' => 'certification_decisions.decision_status',
            default => 'COALESCE(certification_decisions.decided_at, certification_decisions.created_at)',
        };

        return $this->applyOrder($query, $sort, $filter, 'certification_decisions.id');
    }

    protected function present(Model $row, User $user, ReportFilter $filter): array
    {
        /** @var CertificationDecision $row */
        $status = $this->statusCell($row->decision_status);
        $applicantName = $row->applicant?->name ?? $row->registration?->applicant?->name;
        $schemeName = $row->scheme?->name ?? $row->registration?->scheme?->name;
        $reason = $row->decision_reason ?: ($row->decision_notes ?: $row->notes);
        $decisionMaker = $row->decided_by_name ?: $row->decider?->name;
        $assessmentReference = $row->assessmentExecution?->execution_number
            ?? $row->assessment?->execution_number
            ?? $row->assessmentResult?->result_number;

        $display = [
            'decision_number' => $this->nullableLabel($row->decision_number),
            'registration_number' => $this->nullableLabel($row->registration?->registration_number),
            'applicant_name' => $this->nullableLabel($applicantName),
            'scheme_name' => $this->nullableLabel($schemeName),
            'decided_at' => ReportFormatter::date($row->decided_at ?? $row->created_at),
            'decision_maker' => $this->nullableLabel($decisionMaker),
            'decision_status' => $status['display'],
            'decision_reason' => $this->nullableLabel($reason),
            'assessment_reference' => $this->nullableLabel($assessmentReference),
        ];

        $raw = [
            'decision_number' => $row->decision_number,
            'registration_number' => $row->registration?->registration_number,
            'applicant_name' => $applicantName,
            'scheme_name' => $schemeName,
            'decided_at' => ($row->decided_at ?? $row->created_at)?->toDateString(),
            'decision_maker' => $decisionMaker,
            'decision_status' => $status['raw'],
            'decision_reason' => $reason,
            'assessment_reference' => $assessmentReference,
        ];

        return ReportFormatter::row($display, $raw, ['decision_status' => $status['tone']]);
    }

    protected function statCards(User $user, ReportFilter $filter): array
    {
        $base = $this->query($user, $filter)->reorder();
        $finalStatuses = [
            CertificationDecisionStatus::Competent->value,
            CertificationDecisionStatus::NotYetCompetent->value,
        ];

        return [
            $this->card('Keputusan Berlaku', ReportFormatter::number((clone $base)->count()), 'bi-check2-square', 'primary'),
            $this->card('Keputusan Final', ReportFormatter::number((clone $base)->whereIn('decision_status', $finalStatuses)->count()), 'bi-patch-check', 'info'),
            $this->card('Final Kompeten', ReportFormatter::number((clone $base)->where('decision_status', CertificationDecisionStatus::Competent->value)->count()), 'bi-award', 'success'),
            $this->card('Final Belum Kompeten', ReportFormatter::number((clone $base)->where('decision_status', CertificationDecisionStatus::NotYetCompetent->value)->count()), 'bi-x-octagon', 'danger'),
        ];
    }
}
