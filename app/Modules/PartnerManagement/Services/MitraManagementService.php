<?php

namespace App\Modules\PartnerManagement\Services;

use App\Enums\EntityStatus;
use App\Enums\MitraStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Services\AuditLogService;
use App\Modules\UserManagement\Services\UserManagementService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MitraManagementService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly UserManagementService $users,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, Request $request): Mitra
    {
        return DB::transaction(function () use ($data, $actor, $request): Mitra {
            $attributes = $this->attributes($data);
            $attributes['code'] = $this->resolveCode($data['code'] ?? null);
            $attributes['status'] = MitraStatus::Draft;
            $attributes['is_active'] = false;

            $mitra = Mitra::create($attributes);

            $this->audit->record(
                $actor,
                'mitra.created',
                $mitra,
                null,
                $this->auditValues($mitra),
                "Mitra {$mitra->name} dibuat dengan status draft.",
                $request,
            );

            return $mitra;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Mitra $mitra, array $data, User $actor, Request $request): Mitra
    {
        $oldValues = $this->auditValues($mitra);

        return DB::transaction(function () use ($mitra, $data, $actor, $request, $oldValues): Mitra {
            $attributes = $this->attributes($data);
            $attributes['code'] = $this->resolveCode($data['code'] ?? $mitra->code, $mitra->getKey());

            $mitra->fill($attributes)->save();

            $this->audit->record(
                $actor,
                'mitra.updated',
                $mitra,
                $oldValues,
                $this->auditValues($mitra->fresh()),
                "Data mitra {$mitra->name} diperbarui.",
                $request,
            );

            return $mitra;
        });
    }

    public function changeStatus(
        Mitra $mitra,
        MitraStatus $target,
        ?string $reason,
        User $actor,
        Request $request,
    ): Mitra {
        $current = $mitra->status;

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
            'is_active' => $mitra->is_active,
        ];

        return DB::transaction(function () use ($mitra, $target, $reason, $actor, $request, $oldValues): Mitra {
            $mitra->forceFill([
                'status' => $target,
                'is_active' => $target->isOperational(),
            ])->save();

            $previousLabel = MitraStatus::from($oldValues['status'])->label();
            $summary = "Status mitra {$mitra->name} diubah dari {$previousLabel} menjadi {$target->label()}.";

            if ($reason !== '') {
                $summary .= " Alasan: {$reason}.";
            }

            $this->audit->record(
                $actor,
                'mitra.status_changed',
                $mitra,
                $oldValues,
                [
                    'status' => $target->value,
                    'is_active' => $target->isOperational(),
                    'reason' => $reason !== '' ? $reason : null,
                ],
                $summary,
                $request,
            );

            return $mitra;
        });
    }

    /**
     * Membuat TUK pertama untuk mitra. Relasi satu-satu ditegakkan oleh service
     * dan oleh unique constraint tuks.mitra_id.
     *
     * @param  array<string, mixed>  $data
     */
    public function createTuk(Mitra $mitra, array $data, User $actor, Request $request): Tuk
    {
        try {
            return DB::transaction(function () use ($mitra, $data, $actor, $request): Tuk {
                /** @var Mitra $locked */
                $locked = Mitra::query()->whereKey($mitra->getKey())->lockForUpdate()->firstOrFail();

                if ($locked->tuk()->exists()) {
                    throw ValidationException::withMessages([
                        'tuk' => 'Mitra ini sudah memiliki TUK. Satu mitra hanya boleh memiliki satu TUK.',
                    ]);
                }

                $tuk = Tuk::create([
                    'mitra_id' => $locked->getKey(),
                    'code' => strtoupper(trim((string) $data['code'])),
                    'name' => trim((string) $data['name']),
                    'address' => $data['address'] ?? null,
                    'city' => $data['city'] ?? null,
                    'province' => $data['province'] ?? null,
                    'postal_code' => $data['postal_code'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'email' => $data['email'] ?? null,
                    'contact_person' => $data['contact_person'] ?? null,
                    'capacity' => $data['capacity'] ?? null,
                    'status' => EntityStatus::Active,
                    'is_active' => true,
                ]);

                $this->audit->record(
                    $actor,
                    'mitra.tuk_created',
                    $locked,
                    null,
                    [
                        'tuk_id' => $tuk->getKey(),
                        'tuk_code' => $tuk->code,
                        'tuk_name' => $tuk->name,
                    ],
                    "TUK {$tuk->name} dibuat dan dihubungkan ke mitra {$locked->name}.",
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
     * Membuat akun Admin Mitra baru. Password dibuat acak dan tidak pernah
     * ditampilkan; pengguna menerima tautan reset password melalui email.
     *
     * @param  array<string, mixed>  $data
     * @return array{user: User, reset_link_sent: bool}
     */
    public function provisionAdminUser(Mitra $mitra, array $data, User $actor, Request $request): array
    {
        $user = DB::transaction(function () use ($mitra, $data, $actor, $request): User {
            $user = $this->users->create([
                'name' => trim((string) $data['name']),
                'email' => strtolower(trim((string) $data['email'])),
                'phone' => $data['phone'] ?? null,
                'role' => UserRole::AdminMitra->value,
                'mitra_id' => $mitra->getKey(),
                'tuk_id' => null,
                'password' => Str::password(24),
                'is_active' => true,
            ], $actor, $request);

            $this->audit->record(
                $actor,
                'mitra.admin_user_created',
                $mitra,
                null,
                [
                    'user_id' => $user->getKey(),
                    'name' => $user->name,
                    'email' => $user->email,
                ],
                "Akun Admin Mitra {$user->name} dibuat untuk mitra {$mitra->name}.",
                $request,
            );

            return $user;
        });

        $resetLinkSent = false;

        try {
            $resetLinkSent = Password::sendResetLink(['email' => $user->email]) === Password::RESET_LINK_SENT;
        } catch (\Throwable $exception) {
            Log::warning('Gagal mengirim tautan reset password Admin Mitra.', [
                'user_id' => $user->getKey(),
                'exception' => $exception->getMessage(),
            ]);
        }

        return ['user' => $user, 'reset_link_sent' => $resetLinkSent];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'name' => trim((string) $data['name']),
            'legal_name' => $this->nullableString($data['legal_name'] ?? null),
            'institution_type' => $this->nullableString($data['institution_type'] ?? null),
            'email' => $this->nullableString($data['email'] ?? null, true),
            'phone' => $this->nullableString($data['phone'] ?? null),
            'website' => $this->nullableString($data['website'] ?? null),
            'address' => $this->nullableString($data['address'] ?? null),
            'province' => $this->nullableString($data['province'] ?? null),
            'city' => $this->nullableString($data['city'] ?? null),
            'district' => $this->nullableString($data['district'] ?? null),
            'village' => $this->nullableString($data['village'] ?? null),
            'postal_code' => $this->nullableString($data['postal_code'] ?? null),
            'contact_person' => $this->nullableString($data['contact_person'] ?? null),
            'contact_position' => $this->nullableString($data['contact_position'] ?? null),
            'contact_phone' => $this->nullableString($data['contact_phone'] ?? null),
            'contact_email' => $this->nullableString($data['contact_email'] ?? null, true),
            'leader_name' => $this->nullableString($data['leader_name'] ?? null),
            'leader_position' => $this->nullableString($data['leader_position'] ?? null),
            'legal_number' => $this->nullableString($data['legal_number'] ?? null),
            'legal_date' => $data['legal_date'] ?? null,
            'cooperation_started_at' => $data['cooperation_started_at'] ?? null,
            'cooperation_ended_at' => $data['cooperation_ended_at'] ?? null,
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
            $code = 'MTR-'.now()->format('Ym').'-'.Str::upper(Str::random(5));
        } while (
            Mitra::withTrashed()
                ->where('code', $code)
                ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
                ->exists()
        );

        return $code;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditValues(Mitra $mitra): array
    {
        return [
            'code' => $mitra->code,
            'name' => $mitra->name,
            'legal_name' => $mitra->legal_name,
            'institution_type' => $mitra->institution_type,
            'email' => $mitra->email,
            'phone' => $mitra->phone,
            'website' => $mitra->website,
            'address' => $mitra->address,
            'province' => $mitra->province,
            'city' => $mitra->city,
            'district' => $mitra->district,
            'village' => $mitra->village,
            'postal_code' => $mitra->postal_code,
            'contact_person' => $mitra->contact_person,
            'contact_position' => $mitra->contact_position,
            'contact_phone' => $mitra->contact_phone,
            'contact_email' => $mitra->contact_email,
            'leader_name' => $mitra->leader_name,
            'leader_position' => $mitra->leader_position,
            'legal_number' => $mitra->legal_number,
            'legal_date' => $mitra->legal_date?->format('Y-m-d'),
            'status' => $mitra->status->value,
            'cooperation_started_at' => $mitra->cooperation_started_at?->format('Y-m-d'),
            'cooperation_ended_at' => $mitra->cooperation_ended_at?->format('Y-m-d'),
            'notes' => $mitra->notes,
            'is_active' => $mitra->is_active,
        ];
    }
}
