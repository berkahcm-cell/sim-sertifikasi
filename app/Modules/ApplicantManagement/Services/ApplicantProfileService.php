<?php

namespace App\Modules\ApplicantManagement\Services;

use App\Enums\EntityStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApplicantProfileService
{
    public function __construct(private readonly AuditLogService $audit) {}

    /**
     * Membuat akun Asesi sekaligus profil awalnya. Profil selalu tertaut ke
     * user yang baru dibuat sehingga tidak ada akun tanpa data asesi.
     *
     * @param  array<string, mixed>  $data
     * @return array{user: User, applicant: Applicant}
     */
    public function registerAccount(array $data, Request $request): array
    {
        return DB::transaction(function () use ($data, $request): array {
            $user = User::create([
                'name' => trim((string) $data['name']),
                'username' => $this->nullable($data['username'] ?? null),
                'email' => strtolower(trim((string) $data['email'])),
                'phone' => $this->nullable($data['phone'] ?? null),
                'password' => $data['password'],
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $user->syncRoles([UserRole::Asesi->value]);

            $applicant = Applicant::create(array_merge(
                $this->attributes($data),
                [
                    'user_id' => $user->getKey(),
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'status' => EntityStatus::Active,
                    'is_active' => true,
                ],
            ));

            $this->audit->record(
                $user,
                'applicant.account_registered',
                $applicant,
                null,
                ['name' => $applicant->name, 'email' => $applicant->email, 'nik' => $applicant->maskedNik()],
                "Akun Asesi {$applicant->name} berhasil dibuat.",
                $request,
            );

            return ['user' => $user, 'applicant' => $applicant];
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(Applicant $applicant, array $data, User $actor, Request $request): Applicant
    {
        $old = $this->auditValues($applicant);

        return DB::transaction(function () use ($applicant, $data, $actor, $request, $old): Applicant {
            $applicant->fill($this->attributes($data))->save();

            if ($applicant->user && $applicant->user->is($actor)) {
                $applicant->user->forceFill([
                    'name' => $applicant->name,
                    'phone' => $applicant->phone,
                ])->save();
            }

            $this->audit->record(
                $actor,
                'applicant.profile_updated',
                $applicant,
                $old,
                $this->auditValues($applicant->fresh()),
                "Profil Asesi {$applicant->name} diperbarui.",
                $request,
            );

            return $applicant;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'nik' => $this->nullable($data['nik'] ?? null),
            'name' => trim((string) ($data['name'] ?? '')),
            'email' => isset($data['email']) ? strtolower(trim((string) $data['email'])) : null,
            'phone' => $this->nullable($data['phone'] ?? null),
            'gender' => $this->nullable($data['gender'] ?? null),
            'birth_place' => $this->nullable($data['birth_place'] ?? null),
            'birth_date' => $data['birth_date'] ?? null,
            'address' => $this->nullable($data['address'] ?? null),
            'province' => $this->nullable($data['province'] ?? null),
            'city' => $this->nullable($data['city'] ?? null),
            'district' => $this->nullable($data['district'] ?? null),
            'village' => $this->nullable($data['village'] ?? null),
            'postal_code' => $this->nullable($data['postal_code'] ?? null),
            'education_level' => $this->nullable($data['education_level'] ?? null),
            'occupation' => $this->nullable($data['occupation'] ?? null),
            'institution_name' => $this->nullable($data['institution_name'] ?? null),
            'position' => $this->nullable($data['position'] ?? null),
            'notes' => $this->nullable($data['notes'] ?? null),
        ];
    }

    /**
     * Audit tidak boleh memuat NIK penuh.
     *
     * @return array<string, mixed>
     */
    private function auditValues(Applicant $applicant): array
    {
        return [
            'name' => $applicant->name,
            'email' => $applicant->email,
            'phone' => $applicant->phone,
            'nik' => $applicant->maskedNik(),
            'birth_place' => $applicant->birth_place,
            'birth_date' => $applicant->birth_date?->format('Y-m-d'),
            'gender' => $applicant->gender,
            'province' => $applicant->province,
            'city' => $applicant->city,
            'district' => $applicant->district,
            'village' => $applicant->village,
            'education_level' => $applicant->education_level,
            'occupation' => $applicant->occupation,
            'institution_name' => $applicant->institution_name,
            'position' => $applicant->position,
        ];
    }

    private function nullable(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
