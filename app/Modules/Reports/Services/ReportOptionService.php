<?php

namespace App\Modules\Reports\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Reports\Support\ReportCatalog;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Rbac\DataScope;
use Illuminate\Support\Collection;

/**
 * Opsi filter yang sudah dibatasi scope pengguna. Dipakai untuk mengisi form
 * filter tanpa memuat data di luar kewenangan.
 */
final class ReportOptionService
{
    public function __construct(private readonly DataScope $scope) {}

    /** @return Collection<int, Scheme> */
    public function schemes(User $user): Collection
    {
        if ($user->hasAnyRole([UserRole::AdminMitra->value, UserRole::AdminTuk->value])) {
            $ids = $this->scope->registrations($user)->select('scheme_id');

            return Scheme::query()
                ->whereIn('id', $ids)
                ->orderBy('name')
                ->get(['id', 'name', 'code']);
        }

        return $this->scope->schemes($user)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);
    }

    public function mitras(User $user): Collection
    {
        return $this->scope->mitras($user)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);
    }

    public function tuks(User $user): Collection
    {
        return $this->scope->tuks($user)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);
    }

    public function assessors(User $user): Collection
    {
        return $this->scope->assessors($user)
            ->orderBy('name')
            ->get(['id', 'name', 'registration_number']);
    }

    /**
     * Filter yang ditampilkan di UI sesuai jenis laporan dan kewenangan.
     *
     * @return array<string, bool>
     */
    public function visibleFilters(User $user, string $reportKey): array
    {
        $catalog = ReportCatalog::get($reportKey);
        $key = (string) $catalog['key'];
        $isAsesor = $user->hasRole(UserRole::Asesor->value);
        $isFinance = in_array($key, ['finance', 'finance_invoices', 'finance_payments'], true);

        return [
            'scheme' => true,
            'mitra' => $key !== 'mitras' && ! $isAsesor,
            'tuk' => $key !== 'tuks',
            'assessor' => ! $isAsesor && ! $isFinance && $key !== 'assessors',
            'status' => ! empty($catalog['status_options']),
            'search' => ! empty($catalog['search_placeholder']),
        ];
    }
}
