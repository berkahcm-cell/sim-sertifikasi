<?php

namespace App\Modules\Applicants\Services;

use App\Enums\ApplicantProfileStatus;
use App\Enums\EntityStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Models\ApplicantIdentityChangeRequest;
use App\Modules\Applicants\Support\ApplicantDataMapper;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplicantProfileManagementService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ApplicantProfileStatusService $statuses,
        private readonly ApplicantIdentityChangeService $identity,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{applicant: Applicant, account_mode: string}
     */
    public function create(array $data, User $actor, Request $request): array
    {
        $mode = (string) ($data['account_mode'] ?? 'without_account');

        if ($mode === 'without_account' && ! config('sim_serti.applicant_allow_profile_without_account', true)) {
            throw ValidationException::withMessages([
                'account_mode' => 'Pembuatan profil tanpa akun tidak diizinkan oleh konfigurasi.',
            ]);
        }

        if (in_array($mode, ['with_account', 'link_account'], true)
            && ! $actor->can('applicants.create')) {
            throw new AuthorizationException('Anda tidak berwenang membuat akun Asesi.');
        }

        return DB::transaction(function () use ($data, $actor, $request, $mode): array {
            $user = null;

            if ($mode === 'with_account') {
                $user = User::create([
                    'name' => trim((string) $data['name']),
                    'username' => filled($data['username'] ?? null) ? trim((string) $data['username']) : null,
                    'email' => strtolower(trim((string) $data['email'])),
                    'phone' => $data['phone'] ?? null,
                    'password' => $data['password'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]);
                $user->syncRoles([UserRole::Asesi->value]);
            } elseif ($mode === 'link_account') {
                $user = User::query()->findOrFail((int) $data['user_id']);

                if (Applicant::withTrashed()->where('user_id', $user->getKey())->exists()) {
                    throw ValidationException::withMessages([
                        'user_id' => 'Akun yang dipilih sudah tertaut dengan data Asesi lain.',
                    ]);
                }
            }

            $attributes = ApplicantDataMapper::profileAttributes($data);
            $attributes['status'] = EntityStatus::Active;
            $attributes['is_active'] = true;

            if ($user) {
                $attributes['user_id'] = $user->getKey();
                $attributes['name'] = $attributes['name'] ?? $user->name;
                $attributes['email'] = $attributes['email'] ?? $user->email;
                $attributes['phone'] = $attributes['phone'] ?? $user->phone;
            }

            if (! isset($attributes['citizenship']) || $attributes['citizenship'] === null) {
                $attributes['citizenship'] = 'WNI';
            }

            $applicant = Applicant::create($attributes);
            $this->statuses->refresh($applicant, false, true);

            $this->audit->record(
                $actor,
                'applicant.created',
                $applicant,
                null,
                ApplicantDataMapper::auditValues($applicant),
                'Data asesi '.$applicant->name.' ('.$applicant->applicant_number.') dibuat.',
                $request,
            );

            return ['applicant' => $applicant, 'account_mode' => $mode];
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{applicant: Applicant, identity_request: ?ApplicantIdentityChangeRequest}
     */
    public function updateOwnProfile(Applicant $applicant, array $data, User $actor, Request $request): array
    {
        $oldAudit = ApplicantDataMapper::auditValues($applicant);
        $nonSensitive = $this->nonSensitiveAttributes($data);
        $identityRequest = null;

        $request = DB::transaction(function () use ($applicant, $data, $actor, $request, $nonSensitive, &$identityRequest): Request {
            $identityInput = array_filter(
                array_intersect_key($data, array_flip(ApplicantDataMapper::IDENTITY_FIELDS)),
                static fn (mixed $value): bool => $value !== null && $value !== '',
            );
            $oldIdentity = ApplicantDataMapper::identityValues($applicant);
            $newIdentity = ApplicantDataMapper::identityFromInput($identityInput, $applicant);

            if (ApplicantDataMapper::changes($oldIdentity, $newIdentity) !== []) {
                $payload = array_merge($identityInput, [
                    'reason' => trim((string) ($data['reason'] ?? '')) ?: 'Pengajuan perubahan identitas melalui portal Asesi.',
                ]);
                $identityRequest = $this->identity->submit($applicant, $payload, $actor, $request);
            }

            if ($nonSensitive !== []) {
                $applicant->fill($nonSensitive);
                $applicant->save();

                if ($applicant->user && $applicant->user->is($actor) && array_key_exists('phone', $nonSensitive)) {
                    $applicant->user->forceFill(['phone' => $applicant->phone])->save();
                }

                $this->statuses->refresh($applicant, true);
            }

            return $request;
        });

        if ($nonSensitive !== [] || $identityRequest === null) {
            $fresh = $applicant->fresh();

            $this->audit->record(
                $actor,
                'applicant.profile_updated',
                $fresh,
                $oldAudit,
                ApplicantDataMapper::auditValues($fresh),
                "Profil Asesi {$fresh->name} diperbarui.",
                $request,
            );
        }

        return ['applicant' => $applicant->fresh(), 'identity_request' => $identityRequest];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateByAdmin(Applicant $applicant, array $data, User $actor, Request $request): Applicant
    {
        $oldAudit = ApplicantDataMapper::auditValues($applicant);
        $nonSensitive = $this->nonSensitiveAttributes($data);

        return DB::transaction(function () use ($applicant, $data, $actor, $request, $oldAudit, $nonSensitive): Applicant {
            $identityInput = array_intersect_key($data, array_flip(ApplicantDataMapper::IDENTITY_FIELDS));
            $oldIdentity = ApplicantDataMapper::identityValues($applicant);
            $newIdentity = ApplicantDataMapper::identityFromInput($identityInput, $applicant);

            if (ApplicantDataMapper::changes($oldIdentity, $newIdentity) !== []) {
                if (! $actor->can('applicants.update_identity')) {
                    throw new AuthorizationException('Anda tidak memiliki izin mengubah data identitas Asesi.');
                }

                $this->identity->applyDirect($applicant, $newIdentity, $actor, $request);
                $applicant->refresh();
            }

            if ($nonSensitive !== []) {
                $applicant->fill($nonSensitive);
                $applicant->save();
            }

            $this->statuses->refresh($applicant, true);

            if (array_key_exists('is_active', $data)) {
                $this->applyActiveState($applicant, (bool) $data['is_active'], $actor, $request);
            }

            $fresh = $applicant->fresh();

            $this->audit->record(
                $actor,
                'applicant.profile_updated',
                $fresh,
                $oldAudit,
                ApplicantDataMapper::auditValues($fresh),
                "Profil Asesi {$fresh->name} diperbarui oleh Admin.",
                $request,
            );

            return $fresh;
        });
    }

    public function verify(Applicant $applicant, User $actor, Request $request): Applicant
    {
        if (! $applicant->isProfileComplete()) {
            throw ValidationException::withMessages([
                'profile' => 'Profil belum lengkap. Lengkapi field wajib sebelum verifikasi.',
            ]);
        }

        $old = ApplicantDataMapper::auditValues($applicant);

        return DB::transaction(function () use ($applicant, $actor, $request, $old): Applicant {
            $applicant->forceFill([
                'profile_status' => ApplicantProfileStatus::Verified,
                'profile_verified_at' => now(),
                'profile_verified_by' => $actor->getKey(),
                'profile_revision_notes' => null,
            ])->save();

            $fresh = $applicant->fresh();
            $this->audit->record(
                $actor,
                'applicant.verified',
                $fresh,
                $old,
                ApplicantDataMapper::auditValues($fresh),
                "Profil Asesi {$fresh->name} diverifikasi.",
                $request,
            );

            return $fresh;
        });
    }

    public function rejectRevision(Applicant $applicant, string $reason, User $actor, Request $request): Applicant
    {
        $old = ApplicantDataMapper::auditValues($applicant);

        return DB::transaction(function () use ($applicant, $reason, $actor, $request, $old): Applicant {
            $applicant->forceFill([
                'profile_status' => ApplicantProfileStatus::NeedsRevision,
                'profile_verified_at' => null,
                'profile_verified_by' => null,
                'profile_revision_notes' => $reason,
            ])->save();

            $fresh = $applicant->fresh();
            $this->audit->record(
                $actor,
                'applicant.revision_rejected',
                $fresh,
                $old,
                ApplicantDataMapper::auditValues($fresh) + ['revision_notes' => $reason],
                "Profil Asesi {$fresh->name} dikembalikan untuk revisi.",
                $request,
            );

            return $fresh;
        });
    }

    public function toggleActive(Applicant $applicant, User $actor, Request $request): Applicant
    {
        $old = ApplicantDataMapper::auditValues($applicant);

        return DB::transaction(function () use ($applicant, $actor, $request, $old): Applicant {
            $this->applyActiveState($applicant, ! $applicant->is_active, $actor, $request);
            $fresh = $applicant->fresh();

            $this->audit->record(
                $actor,
                $fresh->is_active ? 'applicant.activated' : 'applicant.deactivated',
                $fresh,
                $old,
                ApplicantDataMapper::auditValues($fresh),
                "Status aktif Asesi {$fresh->name} diubah menjadi ".($fresh->is_active ? 'aktif' : 'tidak aktif').'.',
                $request,
            );

            return $fresh;
        });
    }

    private function applyActiveState(Applicant $applicant, bool $active, User $actor, Request $request): void
    {
        $applicant->is_active = $active;
        $applicant->status = $active ? EntityStatus::Active : EntityStatus::Inactive;

        if (! $active) {
            $applicant->profile_status = ApplicantProfileStatus::Inactive;
            $applicant->save();
        } else {
            $this->statuses->refresh($applicant, true);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function nonSensitiveAttributes(array $data): array
    {
        $values = ApplicantDataMapper::profileAttributes($data);

        return array_intersect_key($values, array_flip(ApplicantDataMapper::NON_SENSITIVE_FIELDS));
    }
}
