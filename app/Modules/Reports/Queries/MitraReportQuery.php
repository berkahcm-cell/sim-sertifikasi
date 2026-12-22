<?php

namespace App\Modules\Reports\Queries;

use App\Enums\MitraStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Certification\Models\Certificate;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Support\ReportFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class MitraReportQuery extends AbstractReportQuery
{
    protected function query(User $user, ReportFilter $filter): Builder
    {
        $from = $filter->fromDate();
        $to = $filter->toDate();
        $schemeId = $filter->schemeId;

        $query = $this->scope->mitras($user)
            ->select([
                'mitras.id',
                'mitras.code',
                'mitras.name',
                'mitras.status',
                'mitras.cooperation_started_at',
                'mitras.created_at',
            ])
            ->addSelect([
                'applicants_count' => Applicant::query()
                    ->selectRaw('COUNT(DISTINCT applicants.id)')
                    ->whereHas('registrations', function (Builder $registration) use ($from, $to, $schemeId): void {
                        $registration->whereColumn('registrations.mitra_id', 'mitras.id')
                            ->whereRaw('COALESCE(registrations.registered_at, registrations.created_at) BETWEEN ? AND ?', [$from.' 00:00:00', $to.' 23:59:59']);
                        if ($schemeId !== null) {
                            $registration->where('registrations.scheme_id', $schemeId);
                        }
                    }),
                'registrations_count' => Registration::query()
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('registrations.mitra_id', 'mitras.id')
                    ->whereRaw('COALESCE(registrations.registered_at, registrations.created_at) BETWEEN ? AND ?', [$from.' 00:00:00', $to.' 23:59:59'])
                    ->when($schemeId !== null, fn (Builder $registration): Builder => $registration->where('registrations.scheme_id', $schemeId)),
                'assessments_count' => Assessment::query()
                    ->selectRaw('COUNT(*)')
                    ->whereHas('registration', function (Builder $registration) use ($from, $to, $schemeId): void {
                        $registration->whereColumn('registrations.mitra_id', 'mitras.id')
                            ->whereRaw('COALESCE(registrations.registered_at, registrations.created_at) BETWEEN ? AND ?', [$from.' 00:00:00', $to.' 23:59:59']);
                        if ($schemeId !== null) {
                            $registration->where('registrations.scheme_id', $schemeId);
                        }
                    }),
                'certificates_count' => Certificate::query()
                    ->selectRaw('COUNT(*)')
                    ->whereHas('registration', function (Builder $registration) use ($from, $to, $schemeId): void {
                        $registration->whereColumn('registrations.mitra_id', 'mitras.id')
                            ->whereRaw('COALESCE(registrations.registered_at, registrations.created_at) BETWEEN ? AND ?', [$from.' 00:00:00', $to.' 23:59:59']);
                        if ($schemeId !== null) {
                            $registration->where('registrations.scheme_id', $schemeId);
                        }
                    }),
            ]);

        $this->applyDatePeriod($query, 'COALESCE(mitras.cooperation_started_at, mitras.created_at::date)', $filter);

        if ($filter->mitraId !== null) {
            $query->whereKey($filter->mitraId);
        }

        if ($filter->tukId !== null) {
            $query->whereHas('tuk', fn (Builder $tuk): Builder => $tuk->whereKey($filter->tukId));
        }

        if ($filter->schemeId !== null) {
            $query->whereHas('registrations', fn (Builder $registration): Builder => $registration->where('registrations.scheme_id', $filter->schemeId));
        }

        if ($filter->assessorId !== null) {
            $query->whereHas('assessors', fn (Builder $assessor): Builder => $assessor->whereKey($filter->assessorId));
        }

        if ($filter->status !== null) {
            $query->where('mitras.status', $filter->status);
        }

        if ($filter->search !== null) {
            $term = '%'.$filter->search.'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('mitras.name', 'ilike', $term)
                    ->orWhere('mitras.code', 'ilike', $term)
                    ->orWhere('mitras.legal_name', 'ilike', $term);
            });
        }

        $sort = match ($filter->sort) {
            'cooperation_started_at' => 'COALESCE(mitras.cooperation_started_at, mitras.created_at::date)',
            'code' => 'mitras.code',
            default => 'mitras.name',
        };

        return $this->applyOrder($query, $sort, $filter, 'mitras.id');
    }

    protected function present(Model $row, User $user, ReportFilter $filter): array
    {
        /** @var Mitra $row */
        $status = $this->statusCell($row->status);
        $startedAt = $row->cooperation_started_at ?? $row->created_at;
        $applicants = (int) ($row->applicants_count ?? 0);
        $registrations = (int) ($row->registrations_count ?? 0);
        $assessments = (int) ($row->assessments_count ?? 0);
        $certificates = (int) ($row->certificates_count ?? 0);

        $display = [
            'code' => $this->nullableLabel($row->code),
            'name' => $this->nullableLabel($row->name),
            'status' => $status['display'],
            'cooperation_started_at' => ReportFormatter::date($startedAt),
            'applicants_count' => ReportFormatter::number($applicants),
            'registrations_count' => ReportFormatter::number($registrations),
            'assessments_count' => ReportFormatter::number($assessments),
            'certificates_count' => ReportFormatter::number($certificates),
        ];

        $raw = [
            'code' => $row->code,
            'name' => $row->name,
            'status' => $status['raw'],
            'cooperation_started_at' => $startedAt?->toDateString(),
            'applicants_count' => $applicants,
            'registrations_count' => $registrations,
            'assessments_count' => $assessments,
            'certificates_count' => $certificates,
        ];

        return ReportFormatter::row($display, $raw, ['status' => $status['tone']]);
    }

    protected function statCards(User $user, ReportFilter $filter): array
    {
        $base = $this->query($user, $filter)->reorder();

        return [
            $this->card('Total Mitra', ReportFormatter::number((clone $base)->count()), 'bi-building', 'primary'),
            $this->card('Mitra Aktif', ReportFormatter::number((clone $base)->where('status', MitraStatus::Active->value)->count()), 'bi-check2-circle', 'success'),
            $this->card('Menunggu Verifikasi', ReportFormatter::number((clone $base)->where('status', MitraStatus::PendingVerification->value)->count()), 'bi-hourglass-split', 'warning'),
            $this->card('Ditangguhkan / Nonaktif', ReportFormatter::number((clone $base)->whereIn('status', [MitraStatus::Suspended->value, MitraStatus::Inactive->value])->count()), 'bi-pause-circle', 'secondary'),
        ];
    }
}
