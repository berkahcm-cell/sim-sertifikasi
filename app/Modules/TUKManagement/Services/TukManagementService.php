<?php

namespace App\Modules\TUKManagement\Services;

use App\Enums\TukStatus;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\TUKManagement\Models\TukFacility;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TukManagementService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, Request $request): Tuk
    {
        try {
            return DB::transaction(function () use ($data, $actor, $request): Tuk {
                $mitraId = (int) $data['mitra_id'];

                // Kunci baris mitra agar dua request paralel tidak dapat membuat
                // dua TUK untuk mitra yang sama.
                $mitra = Mitra::query()
                    ->whereKey($mitraId)
                    ->lockForUpdate()
                    ->first();

                if (! $mitra) {
                    throw ValidationException::withMessages([
                        'mitra_id' => 'Mitra yang dipilih tidak valid.',
                    ]);
                }

                // withTrashed() mencerminkan unique index pada tuks.mitra_id yang
                // tetap berlaku untuk baris soft-deleted.
                if ($mitra->tuk()->withTrashed()->exists()) {
                    throw ValidationException::withMessages([
                        'mitra_id' => 'Mitra ini sudah memiliki TUK. Satu mitra hanya boleh memiliki satu TUK.',
                    ]);
                }

                $attributes = $this->attributes($data);
                $attributes['mitra_id'] = $mitraId;
                $attributes['code'] = $this->resolveCode($data['code'] ?? null);
                $attributes['status'] = TukStatus::Draft;
                $attributes['is_active'] = false;

                $tuk = Tuk::create($attributes);

                $this->audit->record(
                    $actor,
                    'tuk.created',
                    $tuk,
                    null,
                    $this->auditValues($tuk),
                    "TUK {$tuk->name} dibuat dengan status draft.",
                    $request,
                );

                return $tuk;
            });
        } catch (QueryException $exception) {
            throw ValidationException::withMessages([
                'code' => 'Kode TUK atau relasi mitra sudah digunakan. Periksa kembali data TUK.',
            ])->setPrevious($exception);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Tuk $tuk, array $data, User $actor, Request $request): Tuk
    {
        $oldValues = $this->auditValues($tuk);

        return DB::transaction(function () use ($tuk, $data, $actor, $request, $oldValues): Tuk {
            $attributes = $this->attributes($data);
            $attributes['code'] = $this->resolveCode($data['code'] ?? $tuk->code, $tuk->getKey());

            // mitra_id sengaja tidak pernah diubah di sini. Relasi TUK-mitra
            // bersifat tetap setelah dibuat agar tidak ada pemindahan tenant.
            $tuk->fill($attributes)->save();

            $this->audit->record(
                $actor,
                'tuk.updated',
                $tuk,
                $oldValues,
                $this->auditValues($tuk->fresh()),
                "Data TUK {$tuk->name} diperbarui.",
                $request,
            );

            return $tuk;
        });
    }

    public function changeStatus(
        Tuk $tuk,
        TukStatus $target,
        ?string $reason,
        User $actor,
        Request $request,
    ): Tuk {
        $current = $tuk->status;

        if (! $current->canTransitionTo($target)) {
            throw ValidationException::withMessages([
                'status' => "Transisi status dari {$current->label()} ke {$target->label()} tidak diizinkan.",
            ]);
        }

        $reason = trim((string) $reason);

        if ($target->requiresReason() && $reason === '') {
            throw ValidationException::withMessages([
                'reason' => "Alasan wajib diisi untuk status {$target->label()}.",
            ]);
        }

        $oldValues = [
            'status' => $current->value,
            'is_active' => $tuk->is_active,
        ];

        return DB::transaction(function () use ($tuk, $target, $reason, $actor, $request, $oldValues, $current): Tuk {
            $attributes = [
                'status' => $target,
                'is_active' => $target->isOperational(),
            ];

            if ($target === TukStatus::PendingVerification) {
                $attributes['submitted_at'] = now();
                $attributes['verified_at'] = null;
                $attributes['verified_by'] = null;
            }

            if (in_array($target, [TukStatus::Active, TukStatus::NeedsRevision, TukStatus::Rejected], true)) {
                $attributes['verified_at'] = now();
                $attributes['verified_by'] = $actor->getKey();
            }

            $tuk->forceFill($attributes)->save();

            $summary = "Status TUK {$tuk->name} diubah dari {$current->label()} menjadi {$target->label()}.";

            if ($reason !== '') {
                $summary .= " Alasan: {$reason}.";
            }

            $this->audit->record(
                $actor,
                'tuk.status_changed',
                $tuk,
                $oldValues,
                [
                    'status' => $target->value,
                    'is_active' => $target->isOperational(),
                    'reason' => $reason !== '' ? $reason : null,
                ],
                $summary,
                $request,
            );

            return $tuk;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createFacility(Tuk $tuk, array $data, User $actor, Request $request): TukFacility
    {
        return DB::transaction(function () use ($tuk, $data, $actor, $request): TukFacility {
            $facility = $tuk->facilityItems()->create($this->facilityAttributes($data));

            $this->audit->record(
                $actor,
                'tuk.facility_created',
                $tuk,
                null,
                $this->facilityAuditValues($facility),
                "Fasilitas {$facility->name} ditambahkan ke TUK {$tuk->name}.",
                $request,
            );

            return $facility;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateFacility(
        Tuk $tuk,
        TukFacility $facility,
        array $data,
        User $actor,
        Request $request,
    ): TukFacility {
        $oldValues = $this->facilityAuditValues($facility);

        return DB::transaction(function () use ($tuk, $facility, $data, $actor, $request, $oldValues): TukFacility {
            $facility->fill($this->facilityAttributes($data))->save();

            $this->audit->record(
                $actor,
                'tuk.facility_updated',
                $tuk,
                $oldValues,
                $this->facilityAuditValues($facility->fresh()),
                "Fasilitas {$facility->name} pada TUK {$tuk->name} diperbarui.",
                $request,
            );

            return $facility;
        });
    }

    public function deleteFacility(Tuk $tuk, TukFacility $facility, User $actor, Request $request): void
    {
        $snapshot = $this->facilityAuditValues($facility);

        DB::transaction(function () use ($tuk, $facility, $actor, $request, $snapshot): void {
            $facility->delete();

            $this->audit->record(
                $actor,
                'tuk.facility_deleted',
                $tuk,
                $snapshot,
                null,
                "Fasilitas {$snapshot['name']} dihapus dari TUK {$tuk->name}.",
                $request,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'name' => trim((string) $data['name']),
            'type' => $this->nullableString($data['type'] ?? null),
            'address' => $this->nullableString($data['address'] ?? null),
            'province' => $this->nullableString($data['province'] ?? null),
            'city' => $this->nullableString($data['city'] ?? null),
            'district' => $this->nullableString($data['district'] ?? null),
            'village' => $this->nullableString($data['village'] ?? null),
            'postal_code' => $this->nullableString($data['postal_code'] ?? null),
            'phone' => $this->nullableString($data['phone'] ?? null),
            'email' => $this->nullableString($data['email'] ?? null, true),
            'contact_person' => $this->nullableString($data['contact_person'] ?? null),
            'contact_position' => $this->nullableString($data['contact_position'] ?? null),
            'contact_phone' => $this->nullableString($data['contact_phone'] ?? null),
            'contact_email' => $this->nullableString($data['contact_email'] ?? null, true),
            'capacity' => isset($data['capacity']) && $data['capacity'] !== '' ? (int) $data['capacity'] : null,
            'valid_from' => $data['valid_from'] ?? null,
            'valid_until' => $data['valid_until'] ?? null,
            'notes' => $this->nullableString($data['notes'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function facilityAttributes(array $data): array
    {
        return [
            'name' => trim((string) $data['name']),
            'category' => (string) $data['category'],
            'description' => $this->nullableString($data['description'] ?? null),
            'quantity' => isset($data['quantity']) && $data['quantity'] !== '' ? (int) $data['quantity'] : null,
            'condition' => (string) $data['condition'],
            'notes' => $this->nullableString($data['notes'] ?? null),
        ];
    }

    private function nullableString(mixed $value, bool $lowercase = false): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        return $lowercase ? strtolower($value) : $value;
    }

    private function resolveCode(?string $code, ?int $ignoreId = null): string
    {
        $code = strtoupper(trim((string) $code));

        if ($code !== '') {
            return $code;
        }

        do {
            $code = 'TUK-'.now()->format('Ym').'-'.Str::upper(Str::random(5));
        } while (
            Tuk::withTrashed()
                ->where('code', $code)
                ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
                ->exists()
        );

        return $code;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditValues(Tuk $tuk): array
    {
        return [
            'mitra_id' => $tuk->mitra_id,
            'code' => $tuk->code,
            'name' => $tuk->name,
            'type' => $tuk->type,
            'address' => $tuk->address,
            'province' => $tuk->province,
            'city' => $tuk->city,
            'district' => $tuk->district,
            'village' => $tuk->village,
            'postal_code' => $tuk->postal_code,
            'phone' => $tuk->phone,
            'email' => $tuk->email,
            'contact_person' => $tuk->contact_person,
            'contact_position' => $tuk->contact_position,
            'contact_phone' => $tuk->contact_phone,
            'contact_email' => $tuk->contact_email,
            'capacity' => $tuk->capacity,
            'status' => $tuk->status->value,
            'valid_from' => $tuk->valid_from?->format('Y-m-d'),
            'valid_until' => $tuk->valid_until?->format('Y-m-d'),
            'notes' => $tuk->notes,
            'is_active' => $tuk->is_active,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function facilityAuditValues(TukFacility $facility): array
    {
        return [
            'facility_id' => $facility->getKey(),
            'name' => $facility->name,
            'category' => $facility->category,
            'description' => $facility->description,
            'quantity' => $facility->quantity,
            'condition' => $facility->condition->value,
            'notes' => $facility->notes,
        ];
    }
}
