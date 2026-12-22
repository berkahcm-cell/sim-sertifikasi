<?php

namespace App\Modules\Reports\Queries;

use App\Enums\CertificateStatus;
use App\Models\User;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Support\ReportFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Laporan sertifikat berdasarkan status aktual data sertifikat.
 *
 * Statistik tidak diturunkan dari keputusan kompeten saja; setiap angka
 * mengikuti kolom status pada tabel sertifikat.
 */
final class CertificateReportQuery extends AbstractReportQuery
{
    protected function query(User $user, ReportFilter $filter): Builder
    {
        $query = $this->scope->certificates($user)
            ->with([
                'registration:id,registration_number,applicant_id,scheme_id',
                'registration.applicant:id,name',
                'registration.scheme:id,name,code',
                'applicant:id,name',
                'scheme:id,name,code',
                'decision:id,decision_status,status',
            ])
            ->select([
                'certificates.id',
                'certificates.certificate_number',
                'certificates.certification_decision_id',
                'certificates.registration_id',
                'certificates.applicant_id',
                'certificates.scheme_id',
                'certificates.status',
                'certificates.issued_at',
                'certificates.valid_until',
                'certificates.created_at',
            ]);

        $this->applyTimestampPeriod($query, 'COALESCE(certificates.issued_at, certificates.created_at)', $filter);

        if ($filter->schemeId !== null) {
            $schemeId = $filter->schemeId;
            $query->where(function (Builder $inner) use ($schemeId): void {
                $inner->where('certificates.scheme_id', $schemeId)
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
            $query->whereHas('registration', function (Builder $registration) use ($assessorId): void {
                $registration->whereHas('assessments', function (Builder $assessment) use ($assessorId): void {
                    $assessment->where('assessor_id', $assessorId)->orWhere('lead_assessor_id', $assessorId);
                })->orWhereHas('scheduleApplicants.schedule.scheduleAssessors', fn (Builder $assignment): Builder => $assignment->where('assessor_id', $assessorId));
            });
        }

        if ($filter->status !== null) {
            $query->where('certificates.status', $filter->status);
        }

        if ($filter->search !== null) {
            $term = '%'.$filter->search.'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('certificates.certificate_number', 'ilike', $term)
                    ->orWhereHas('registration', fn (Builder $registration): Builder => $registration->where('registration_number', 'ilike', $term))
                    ->orWhereHas('applicant', fn (Builder $applicant): Builder => $applicant->where('name', 'ilike', $term))
                    ->orWhereHas('registration.applicant', fn (Builder $applicant): Builder => $applicant->where('name', 'ilike', $term));
            });
        }

        $sort = match ($filter->sort) {
            'certificate_number' => 'certificates.certificate_number',
            'status' => 'certificates.status',
            default => 'COALESCE(certificates.issued_at, certificates.created_at)',
        };

        return $this->applyOrder($query, $sort, $filter, 'certificates.id');
    }

    protected function present(Model $row, User $user, ReportFilter $filter): array
    {
        /** @var Certificate $row */
        $status = $this->statusCell($row->status);
        $decisionStatus = $row->decision !== null
            ? $this->statusCell($row->decision->decision_status)
            : $this->statusCell(null);
        $applicantName = $row->applicant?->name ?? $row->registration?->applicant?->name;
        $schemeName = $row->scheme?->name ?? $row->registration?->scheme?->name;

        $display = [
            'certificate_number' => $this->nullableLabel($row->certificate_number),
            'applicant_name' => $this->nullableLabel($applicantName),
            'scheme_name' => $this->nullableLabel($schemeName),
            'issued_at' => ReportFormatter::date($row->issued_at ?? $row->created_at),
            'valid_until' => ReportFormatter::date($row->valid_until),
            'status' => $status['display'],
            'registration_number' => $this->nullableLabel($row->registration?->registration_number),
            'decision_status' => $row->decision !== null ? $decisionStatus['display'] : '-',
        ];

        $raw = [
            'certificate_number' => $row->certificate_number,
            'applicant_name' => $applicantName,
            'scheme_name' => $schemeName,
            'issued_at' => ($row->issued_at ?? $row->created_at)?->toDateString(),
            'valid_until' => $row->valid_until?->toDateString(),
            'status' => $status['raw'],
            'registration_number' => $row->registration?->registration_number,
            'decision_status' => $row->decision !== null ? $decisionStatus['raw'] : null,
        ];

        return ReportFormatter::row($display, $raw, [
            'status' => $status['tone'],
            'decision_status' => $row->decision !== null ? $decisionStatus['tone'] : 'secondary',
        ]);
    }

    protected function statCards(User $user, ReportFilter $filter): array
    {
        $base = $this->query($user, $filter)->reorder();

        return [
            $this->card('Total Sertifikat', ReportFormatter::number((clone $base)->count()), 'bi-award', 'primary'),
            $this->card('Diterbitkan', ReportFormatter::number((clone $base)->where('status', CertificateStatus::Issued->value)->count()), 'bi-envelope-paper', 'info'),
            $this->card('Aktif', ReportFormatter::number((clone $base)->where('status', CertificateStatus::Active->value)->count()), 'bi-patch-check', 'success'),
            $this->card('Kedaluwarsa', ReportFormatter::number((clone $base)->where('status', CertificateStatus::Expired->value)->count()), 'bi-calendar-x', 'warning'),
            $this->card('Dicabut', ReportFormatter::number((clone $base)->where('status', CertificateStatus::Revoked->value)->count()), 'bi-x-octagon', 'danger'),
        ];
    }
}
