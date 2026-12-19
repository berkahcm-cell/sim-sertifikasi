<?php

namespace App\Modules\Payments\Services;

use App\Enums\CertificationFeeStatus;
use App\Models\User;
use App\Modules\Payments\Models\CertificationFee;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengelolaan tarif sertifikasi per skema dan opsional per Mitra.
 *
 * Tarif yang sudah dipakai invoice tidak boleh diubah lagi. Invoice menyimpan
 * snapshot item dan nominal sehingga perubahan tarif setelahnya tidak pernah
 * mengubah tagihan lama.
 */
class CertificationFeeService
{
    public function __construct(private readonly AuditLogService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, Request $request): CertificationFee
    {
        return DB::transaction(function () use ($data, $actor, $request): CertificationFee {
            $attributes = $this->validatedAttributes($data);

            $this->assertNoOverlap($attributes);

            $fee = CertificationFee::create([
                ...$attributes,
                'status' => CertificationFeeStatus::Active,
                'created_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
            ]);

            $this->audit->record(
                $actor,
                'certification_fee.created',
                $fee,
                null,
                $this->auditValues($fee),
                'Menambahkan tarif sertifikasi '.$fee->fee_name.'.',
                $request,
            );

            return $fee->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(CertificationFee $fee, array $data, User $actor, Request $request): CertificationFee
    {
        return DB::transaction(function () use ($fee, $data, $actor, $request): CertificationFee {
            /** @var CertificationFee $locked */
            $locked = CertificationFee::query()->whereKey($fee->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isUsed()) {
                throw ValidationException::withMessages([
                    'fee' => 'Tarif yang sudah digunakan pada invoice tidak dapat diubah. Nonaktifkan tarif dan buat tarif baru.',
                ]);
            }

            $old = $this->auditValues($locked);
            $attributes = $this->validatedAttributes($data, $locked);

            $this->assertNoOverlap($attributes, $locked->getKey());

            $locked->fill([...$attributes, 'updated_by' => $actor->getKey()])->save();

            $this->audit->record(
                $actor,
                'certification_fee.updated',
                $locked,
                $old,
                $this->auditValues($locked->refresh()),
                'Memperbarui tarif sertifikasi '.$locked->fee_name.'.',
                $request,
            );

            return $locked->refresh();
        });
    }

    public function setStatus(CertificationFee $fee, CertificationFeeStatus $status, User $actor, Request $request): CertificationFee
    {
        return DB::transaction(function () use ($fee, $status, $actor, $request): CertificationFee {
            /** @var CertificationFee $locked */
            $locked = CertificationFee::query()->whereKey($fee->getKey())->lockForUpdate()->firstOrFail();
            $old = $locked->status;

            $locked->forceFill([
                'status' => $status,
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->audit->record(
                $actor,
                'certification_fee.status_changed',
                $locked,
                ['status' => $old?->value],
                ['status' => $status->value],
                'Mengubah status tarif sertifikasi.',
                $request,
            );

            return $locked->refresh();
        });
    }

    public function delete(CertificationFee $fee, User $actor, Request $request): void
    {
        DB::transaction(function () use ($fee, $actor, $request): void {
            $locked = CertificationFee::query()->whereKey($fee->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isUsed()) {
                throw ValidationException::withMessages([
                    'fee' => 'Tarif yang sudah digunakan pada invoice tidak dapat dihapus.',
                ]);
            }

            $values = $this->auditValues($locked);
            $locked->delete();

            $this->audit->record(
                $actor,
                'certification_fee.deleted',
                $locked,
                $values,
                null,
                'Menghapus tarif sertifikasi yang belum digunakan.',
                $request,
            );
        });
    }

    /**
     * Tarif efektif: override Mitra diprioritaskan di atas tarif global.
     */
    public function resolveFor(int $schemeId, ?int $mitraId = null, ?string $date = null): ?CertificationFee
    {
        $date ??= now('Asia/Jakarta')->toDateString();

        $base = CertificationFee::query()
            ->active()
            ->effectiveOn($date)
            ->where('scheme_id', $schemeId);

        if ($mitraId) {
            $override = (clone $base)
                ->where('mitra_id', $mitraId)
                ->orderByDesc('effective_from')
                ->orderByDesc('id')
                ->first();

            if ($override) {
                return $override;
            }
        }

        return $base->whereNull('mitra_id')
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return list<CertificationFee>
     */
    public function applicableForScheme(int $schemeId, ?int $mitraId = null, ?string $date = null): array
    {
        $date ??= now('Asia/Jakarta')->toDateString();

        return CertificationFee::query()
            ->active()
            ->effectiveOn($date)
            ->where('scheme_id', $schemeId)
            ->where(function ($query) use ($mitraId): void {
                $query->whereNull('mitra_id');

                if ($mitraId) {
                    $query->orWhere('mitra_id', $mitraId);
                }
            })
            ->orderBy('mitra_id')
            ->orderByDesc('effective_from')
            ->get()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validatedAttributes(array $data, ?CertificationFee $existing = null): array
    {
        $schemeId = (int) ($data['scheme_id'] ?? $existing?->scheme_id ?? 0);
        $scheme = Scheme::query()->find($schemeId);

        if (! $scheme) {
            throw ValidationException::withMessages(['scheme_id' => 'Skema tidak ditemukan.']);
        }

        $amount = (float) ($data['amount'] ?? $existing?->amount ?? 0);

        if ($amount < 0) {
            throw ValidationException::withMessages(['amount' => 'Nominal tarif tidak boleh negatif.']);
        }

        $effectiveFrom = (string) ($data['effective_from'] ?? $existing?->effective_from?->toDateString() ?? now('Asia/Jakarta')->toDateString());
        $effectiveUntil = $data['effective_until'] ?? $existing?->effective_until?->toDateString();

        if (filled($effectiveUntil) && $effectiveUntil < $effectiveFrom) {
            throw ValidationException::withMessages([
                'effective_until' => 'Tanggal berakhir harus sama atau setelah tanggal mulai berlaku.',
            ]);
        }

        return [
            'scheme_id' => $schemeId,
            'mitra_id' => filled($data['mitra_id'] ?? null) ? (int) $data['mitra_id'] : ($existing?->mitra_id ?: null),
            'fee_name' => trim((string) ($data['fee_name'] ?? $existing?->fee_name ?? 'Biaya Sertifikasi '.$scheme->name)),
            'fee_description' => $data['fee_description'] ?? $existing?->fee_description,
            'amount' => round($amount, 2),
            'currency' => strtoupper((string) ($data['currency'] ?? $existing?->currency ?? 'IDR')),
            'effective_from' => $effectiveFrom,
            'effective_until' => filled($effectiveUntil) ? $effectiveUntil : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function assertNoOverlap(array $attributes, ?int $ignoreId = null): void
    {
        $query = CertificationFee::query()
            ->active()
            ->where('scheme_id', $attributes['scheme_id'])
            ->when($attributes['mitra_id'] === null,
                fn ($query) => $query->whereNull('mitra_id'),
                fn ($query) => $query->where('mitra_id', $attributes['mitra_id']))
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->where(function ($query) use ($attributes): void {
                $query->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', $attributes['effective_from']);
            })
            ->when($attributes['effective_until'], fn ($query, string $until) => $query->whereDate('effective_from', '<=', $until));

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'effective_from' => 'Terdapat tarif aktif lain untuk skema dan Mitra yang sama pada periode tersebut.',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function auditValues(CertificationFee $fee): array
    {
        return [
            'scheme_id' => $fee->scheme_id,
            'mitra_id' => $fee->mitra_id,
            'fee_name' => $fee->fee_name,
            'amount' => (float) $fee->amount,
            'currency' => $fee->currency,
            'effective_from' => $fee->effective_from?->toDateString(),
            'effective_until' => $fee->effective_until?->toDateString(),
            'status' => $fee->status?->value,
        ];
    }
}
