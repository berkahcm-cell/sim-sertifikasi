<?php

namespace App\Modules\ApplicantManagement\Services;

use App\Enums\EntityStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Services\ApplicantProfileStatusService;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApplicantProfileService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ApplicantProfileStatusService $statuses,
    ) {}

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

            $this->statuses->refresh($applicant, false, true);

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
            'citizenship' => $this->nullable($data['citizenship'] ?? null) ?? 'WNI',
            'religion' => $this->nullable($data['religion'] ?? null),
            'marital_status' => $this->nullable($data['marital_status'] ?? null),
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

    private function nullable(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
