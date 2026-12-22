<?php

namespace App\Modules\Reports\Queries;

use App\Enums\RegistrationStatus;
use App\Models\User;
use App\Modules\Registration\Models\Registration;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Support\ReportFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class RegistrationReportQuery extends AbstractReportQuery
{
    /** @var array<string, list<string>> */
    private const ADMIN_STATUS_TO_REGISTRATION = [
        'draft' => [RegistrationStatus::Draft->value],
        'pending' => [RegistrationStatus::Submitted->value, RegistrationStatus::UnderReview->value],
        'revision' => [RegistrationStatus::Revision->value],
        'verified' => [RegistrationStatus::Verified->value],
        'rejected' => [RegistrationStatus::Rejected->value],
        'cancelled' => [RegistrationStatus::Withdrawn->value],
    ];

    /** @var array<string, string> */
    private const ADMIN_STATUS_LABELS = [
        'draft' => 'Belum Diajukan',
        'pending' => 'Menunggu Verifikasi',
        'revision' => 'Perlu Revisi',
        'verified' => 'Terverifikasi',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];

    protected function query(User $user, ReportFilter $filter): Builder
    {
        $query = $this->scope->registrations($user)
            ->with([
                'applicant:id,name',
                'scheme:id,name,code',
                'schemeVersion:id,version',
                'mitra:id,name',
                'tuk:id,name',
                'apl01Form:id,registration_id,status',
                'apl02Form:id,registration_id,status',
            ])
            ->select([
                'registrations.id',
                'registrations.registration_number',
                'registrations.applicant_id',
                'registrations.scheme_id',
                'registrations.scheme_version_id',
                'registrations.mitra_id',
                'registrations.tuk_id',
                'registrations.status',
                'registrations.registered_at',
                'registrations.created_at',
            ]);

        $this->applyTimestampPeriod($query, 'COALESCE(registrations.registered_at, registrations.created_at)', $filter);

        if ($filter->schemeId !== null) {
            $query->where('registrations.scheme_id', $filter->schemeId);
        }

        if ($filter->mitraId !== null) {
            $query->where('registrations.mitra_id', $filter->mitraId);
        }

        if ($filter->tukId !== null) {
            $query->where('registrations.tuk_id', $filter->tukId);
        }

        if ($filter->assessorId !== null) {
            $assessorId = $filter->assessorId;
            $query->where(function (Builder $inner) use ($assessorId): void {
                $inner->whereHas('assessments', function (Builder $assessment) use ($assessorId): void {
                    $assessment->where('assessor_id', $assessorId)->orWhere('lead_assessor_id', $assessorId);
                })->orWhereHas('scheduleApplicants.schedule.scheduleAssessors', fn (Builder $assignment): Builder => $assignment->where('assessor_id', $assessorId));
            });
        }

        if ($filter->status !== null) {
            $query->where('registrations.status', $filter->status);
        }

        if (($adminStatus = $filter->extraValue('admin_status')) !== null) {
            $query->whereIn('registrations.status', self::ADMIN_STATUS_TO_REGISTRATION[$adminStatus] ?? []);
        }

        if ($filter->search !== null) {
            $term = '%'.$filter->search.'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('registration_number', 'ilike', $term)
                    ->orWhereHas('applicant', fn (Builder $applicant): Builder => $applicant->where('name', 'ilike', $term));
            });
        }

        $sort = match ($filter->sort) {
            'registration_number' => 'registrations.registration_number',
            'status' => 'registrations.status',
            default => 'COALESCE(registrations.registered_at, registrations.created_at)',
        };

        return $this->applyOrder($query, $sort, $filter, 'registrations.id');
    }

    protected function present(Model $row, User $user, ReportFilter $filter): array
    {
        /** @var Registration $row */
        $status = $this->statusCell($row->status);
        $apl01 = $this->statusCell($row->apl01Form?->status);
        $apl02 = $this->statusCell($row->apl02Form?->status);
        $adminKey = $this->adminStatusKey($row->status);
        $adminLabel = self::ADMIN_STATUS_LABELS[$adminKey] ?? '-';

        $display = [
            'registration_number' => $this->nullableLabel($row->registration_number),
            'applicant_name' => $this->nullableLabel($row->applicant?->name),
            'scheme_name' => $this->nullableLabel($row->scheme?->name),
            'scheme_version' => $this->nullableLabel($row->schemeVersion?->version),
            'mitra_name' => $this->nullableLabel($row->mitra?->name),
            'tuk_name' => $this->nullableLabel($row->tuk?->name),
            'registered_at' => ReportFormatter::date($row->registered_at ?? $row->created_at),
            'status' => $status['display'],
            'apl01_status' => $apl01['display'],
            'apl02_status' => $apl02['display'],
            'admin_status' => $adminLabel,
        ];

        $raw = [
            'registration_number' => $row->registration_number,
            'applicant_name' => $row->applicant?->name,
            'scheme_name' => $row->scheme?->name,
            'scheme_version' => $row->schemeVersion?->version,
            'mitra_name' => $row->mitra?->name,
            'tuk_name' => $row->tuk?->name,
            'registered_at' => ($row->registered_at ?? $row->created_at)?->toDateString(),
            'status' => $status['raw'],
            'apl01_status' => $apl01['raw'],
            'apl02_status' => $apl02['raw'],
            'admin_status' => $adminKey,
        ];

        return ReportFormatter::row($display, $raw, [
            'status' => $status['tone'],
            'apl01_status' => $apl01['tone'],
            'apl02_status' => $apl02['tone'],
            'admin_status' => $this->adminStatusTone($adminKey),
        ]);
    }

    protected function statCards(User $user, ReportFilter $filter): array
    {
        $base = $this->query($user, $filter)->reorder();

        return [
            $this->card('Total Pendaftaran', ReportFormatter::number((clone $base)->count()), 'bi-clipboard-plus', 'primary'),
            $this->card('Terverifikasi', ReportFormatter::number((clone $base)->where('status', RegistrationStatus::Verified->value)->count()), 'bi-patch-check', 'success'),
            $this->card('Menunggu Verifikasi', ReportFormatter::number((clone $base)->whereIn('status', [RegistrationStatus::Submitted->value, RegistrationStatus::UnderReview->value])->count()), 'bi-hourglass-split', 'warning'),
            $this->card('Ditolak', ReportFormatter::number((clone $base)->where('status', RegistrationStatus::Rejected->value)->count()), 'bi-x-octagon', 'danger'),
        ];
    }

    private function adminStatusKey(RegistrationStatus|string|null $status): string
    {
        $value = $status instanceof RegistrationStatus ? $status->value : (string) $status;

        return match ($value) {
            RegistrationStatus::Submitted->value, RegistrationStatus::UnderReview->value => 'pending',
            RegistrationStatus::Revision->value => 'revision',
            RegistrationStatus::Verified->value => 'verified',
            RegistrationStatus::Rejected->value => 'rejected',
            RegistrationStatus::Withdrawn->value => 'cancelled',
            default => 'draft',
        };
    }

    private function adminStatusTone(string $key): string
    {
        return match ($key) {
            'verified' => 'success',
            'pending' => 'warning',
            'revision' => 'warning',
            'rejected' => 'danger',
            'cancelled' => 'dark',
            default => 'secondary',
        };
    }
}
