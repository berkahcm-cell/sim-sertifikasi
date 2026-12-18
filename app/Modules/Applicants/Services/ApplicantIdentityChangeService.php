<?php

namespace App\Modules\Applicants\Services;

use App\Enums\ApplicantIdentityChangeStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Models\ApplicantIdentityChangeHistory;
use App\Modules\Applicants\Models\ApplicantIdentityChangeRequest;
use App\Modules\Applicants\Support\ApplicantDataMapper;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplicantIdentityChangeService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ApplicantProfileStatusService $statuses,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function submit(Applicant $applicant, array $data, User $actor, Request $request): ?ApplicantIdentityChangeRequest
    {
        if ($applicant->hasPendingIdentityRequest()) {
            throw ValidationException::withMessages([
                'identity' => 'Masih ada permintaan perubahan identitas yang menunggu review Admin LSP.',
            ]);
        }

        $old = ApplicantDataMapper::identityValues($applicant);
        $new = ApplicantDataMapper::identityFromInput($data, $applicant);
        $changes = ApplicantDataMapper::changes($old, $new);

        if ($changes === []) {
            return null;
        }

        return DB::transaction(function () use ($applicant, $old, $new, $changes, $actor, $request, $data): ApplicantIdentityChangeRequest {
            $changeRequest = ApplicantIdentityChangeRequest::create([
                'applicant_id' => $applicant->getKey(),
                'requested_by' => $actor->getKey(),
                'old_values' => $old,
                'new_values' => $new,
                'status' => ApplicantIdentityChangeStatus::Pending,
                'reason' => $data['reason'] ?? 'Pengajuan perubahan data identitas dari portal Asesi.',
            ]);

            ApplicantIdentityChangeHistory::create([
                'applicant_id' => $applicant->getKey(),
                'identity_change_request_id' => $changeRequest->getKey(),
                'action' => 'requested',
                'changed_fields' => array_keys($changes),
                'old_values' => ApplicantDataMapper::maskValues($old),
                'new_values' => ApplicantDataMapper::maskValues($new),
                'actor_id' => $actor->getKey(),
                'notes' => $changeRequest->reason,
            ]);

            $this->audit->record(
                $actor,
                'applicant.identity_change_requested',
                $applicant,
                ApplicantDataMapper::maskValues($old),
                ApplicantDataMapper::maskValues($new),
                'Permintaan perubahan identitas Asesi '.$applicant->name.' diajukan untuk review.',
                $request,
            );

            return $changeRequest;
        });
    }

    public function approve(ApplicantIdentityChangeRequest $changeRequest, User $actor, Request $request, ?string $notes = null): ApplicantIdentityChangeRequest
    {
        if ($changeRequest->status !== ApplicantIdentityChangeStatus::Pending) {
            throw ValidationException::withMessages(['identity' => 'Permintaan identitas ini sudah diproses.']);
        }

        return DB::transaction(function () use ($changeRequest, $actor, $request, $notes): ApplicantIdentityChangeRequest {
            $applicant = $changeRequest->applicant()->lockForUpdate()->firstOrFail();
            $old = ApplicantDataMapper::identityValues($applicant);
            $new = array_merge($old, (array) $changeRequest->new_values);
            $changes = ApplicantDataMapper::changes($old, $new);

            if (isset($changes['nik']) && filled($new['nik'] ?? null)
                && Applicant::withTrashed()->where('nik', $new['nik'])->whereKeyNot($applicant->getKey())->exists()) {
                throw ValidationException::withMessages([
                    'identity' => 'NIK yang diajukan sudah digunakan oleh data Asesi lain.',
                ]);
            }

            $applicant->fill($new);
            $applicant->save();

            if ($applicant->user && array_key_exists('name', $changes)) {
                $applicant->user->forceFill(['name' => $applicant->name])->save();
            }

            $this->statuses->refresh($applicant, true);

            $changeRequest->forceFill([
                'status' => ApplicantIdentityChangeStatus::Approved,
                'reviewed_by' => $actor->getKey(),
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ])->save();

            ApplicantIdentityChangeHistory::create([
                'applicant_id' => $applicant->getKey(),
                'identity_change_request_id' => $changeRequest->getKey(),
                'action' => 'approved',
                'changed_fields' => array_keys($changes),
                'old_values' => ApplicantDataMapper::maskValues($old),
                'new_values' => ApplicantDataMapper::maskValues($new),
                'actor_id' => $actor->getKey(),
                'notes' => $notes,
            ]);

            $this->audit->record(
                $actor,
                'applicant.identity_change_approved',
                $applicant,
                ApplicantDataMapper::maskValues($old),
                ApplicantDataMapper::maskValues($new),
                'Perubahan identitas Asesi '.$applicant->name.' disetujui.',
                $request,
            );

            return $changeRequest->fresh();
        });
    }

    public function reject(ApplicantIdentityChangeRequest $changeRequest, User $actor, Request $request, string $reason): ApplicantIdentityChangeRequest
    {
        if ($changeRequest->status !== ApplicantIdentityChangeStatus::Pending) {
            throw ValidationException::withMessages(['identity' => 'Permintaan identitas ini sudah diproses.']);
        }

        return DB::transaction(function () use ($changeRequest, $actor, $request, $reason): ApplicantIdentityChangeRequest {
            $applicant = $changeRequest->applicant()->firstOrFail();
            $old = (array) $changeRequest->old_values;
            $new = (array) $changeRequest->new_values;

            $changeRequest->forceFill([
                'status' => ApplicantIdentityChangeStatus::Rejected,
                'reviewed_by' => $actor->getKey(),
                'reviewed_at' => now(),
                'review_notes' => $reason,
            ])->save();

            ApplicantIdentityChangeHistory::create([
                'applicant_id' => $applicant->getKey(),
                'identity_change_request_id' => $changeRequest->getKey(),
                'action' => 'rejected',
                'changed_fields' => array_keys(ApplicantDataMapper::changes($old, $new)),
                'old_values' => ApplicantDataMapper::maskValues($old),
                'new_values' => ApplicantDataMapper::maskValues($new),
                'actor_id' => $actor->getKey(),
                'notes' => $reason,
            ]);

            $this->audit->record(
                $actor,
                'applicant.identity_change_rejected',
                $applicant,
                ApplicantDataMapper::maskValues($old),
                ApplicantDataMapper::maskValues($new),
                'Perubahan identitas Asesi '.$applicant->name.' ditolak: '.$reason,
                $request,
            );

            return $changeRequest->fresh();
        });
    }

    /**
     * Perubahan identitas langsung oleh Admin LSP yang memiliki izin
     * applicants.update_identity. Tidak menyentuh snapshot transaksi lain.
     *
     * @param  array<string, mixed>  $identityData
     */
    public function applyDirect(Applicant $applicant, array $identityData, User $actor, Request $request): ?ApplicantIdentityChangeHistory
    {
        if (! $actor->can('applicants.update_identity')) {
            throw new AuthorizationException('Anda tidak berwenang mengubah data identitas secara langsung.');
        }

        $old = ApplicantDataMapper::identityValues($applicant);
        $new = ApplicantDataMapper::identityFromInput($identityData, $applicant);
        $changes = ApplicantDataMapper::changes($old, $new);

        if ($changes === []) {
            return null;
        }

        return DB::transaction(function () use ($applicant, $old, $new, $changes, $actor, $request): ApplicantIdentityChangeHistory {
            $lockedApplicant = Applicant::query()->lockForUpdate()->findOrFail($applicant->getKey());

            if (isset($changes['nik']) && filled($new['nik'] ?? null)
                && Applicant::withTrashed()->where('nik', $new['nik'])->whereKeyNot($lockedApplicant->getKey())->exists()) {
                throw ValidationException::withMessages([
                    'nik' => 'NIK sudah digunakan oleh data Asesi lain.',
                ]);
            }

            $lockedApplicant->fill($new);
            $lockedApplicant->save();

            if ($lockedApplicant->user && array_key_exists('name', $changes)) {
                $lockedApplicant->user->forceFill(['name' => $lockedApplicant->name])->save();
            }

            $this->statuses->refresh($lockedApplicant, true);

            $history = ApplicantIdentityChangeHistory::create([
                'applicant_id' => $lockedApplicant->getKey(),
                'identity_change_request_id' => null,
                'action' => 'direct_update',
                'changed_fields' => array_keys($changes),
                'old_values' => ApplicantDataMapper::maskValues($old),
                'new_values' => ApplicantDataMapper::maskValues($new),
                'actor_id' => $actor->getKey(),
                'notes' => 'Perubahan identitas langsung oleh '.$actor->name,
            ]);

            $this->audit->record(
                $actor,
                'applicant.identity_updated',
                $lockedApplicant,
                ApplicantDataMapper::maskValues($old),
                ApplicantDataMapper::maskValues($new),
                'Data identitas Asesi '.$lockedApplicant->name.' diperbarui langsung oleh Admin LSP.',
                $request,
            );

            $applicant->setRawAttributes($lockedApplicant->getAttributes(), true);

            return $history;
        });
    }
}
