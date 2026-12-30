<?php

namespace App\Modules\WhatsAppNotification\Services;

use App\Enums\AssessorAssignmentStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Registration\Models\Registration;
use App\Support\Rbac\DataScope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Sumber nomor pengirim/penerima dan scoping akses WhatsApp.
 */
class WhatsAppAccessService
{
    public function __construct(
        private readonly PhoneNumberService $phones,
        private readonly DataScope $scope,
    ) {}

    /**
     * @return array{
     *     name: string,
     *     role: string,
     *     role_label: string,
     *     raw_phone: string|null,
     *     phone: string|null,
     *     valid: bool,
     *     source: string,
     *     assessor_id: int|null,
     *     warning: string|null
     * }
     */
    public function senderProfile(User $user): array
    {
        $preferred = $user->preferredRole();
        $isAssessor = $user->hasRole(UserRole::Asesor->value);

        if ($isAssessor) {
            $assessor = $user->assessor;
            $raw = $assessor?->phone;
            $phone = $this->phones->normalize($raw);
            $source = 'Profil Asesor (assessors.phone)';
            $role = UserRole::Asesor->value;
            $roleLabel = UserRole::Asesor->label();
            $warning = $phone === null
                ? 'Nomor WhatsApp Asesor belum tersedia atau tidak valid pada profil Asesor di database. Lengkapi nomor aktif pada profil Asesor sebelum mengirim notifikasi.'
                : null;

            return [
                'name' => $assessor?->displayName() ?: $user->name,
                'role' => $role,
                'role_label' => $roleLabel,
                'raw_phone' => filled($raw) ? (string) $raw : null,
                'phone' => $phone,
                'valid' => $phone !== null,
                'source' => $source,
                'assessor_id' => $assessor?->getKey(),
                'warning' => $warning,
            ];
        }

        $raw = $user->phone;
        $phone = $this->phones->normalize($raw);
        $role = $preferred?->value ?? UserRole::AdminLsp->value;
        $roleLabel = $preferred?->label() ?? UserRole::AdminLsp->label();
        $warning = $phone === null
            ? 'Nomor WhatsApp pada profil akun belum tersedia atau tidak valid. Lengkapi nomor pada Profil Saya / Pengaturan Nomor Pengirim sebelum mengirim notifikasi.'
            : null;

        return [
            'name' => $user->name,
            'role' => $role,
            'role_label' => $roleLabel,
            'raw_phone' => filled($raw) ? (string) $raw : null,
            'phone' => $phone,
            'valid' => $phone !== null,
            'source' => 'Profil Pengguna (users.phone)',
            'assessor_id' => null,
            'warning' => $warning,
        ];
    }

    /**
     * @return array{
     *     name: string,
     *     raw_phone: string|null,
     *     phone: string|null,
     *     valid: bool,
     *     source: string,
     *     warning: string|null
     * }
     */
    public function recipientProfile(Applicant|Registration $target): array
    {
        $applicant = $target instanceof Registration ? $target->applicant : $target;

        if (! $applicant) {
            return [
                'name' => '-',
                'raw_phone' => null,
                'phone' => null,
                'valid' => false,
                'source' => '-',
                'warning' => 'Data Asesi penerima tidak ditemukan.',
            ];
        }

        $candidates = [
            ['value' => $applicant->whatsapp, 'source' => 'Profil Asesi (applicants.whatsapp)'],
            ['value' => $applicant->phone, 'source' => 'Profil Asesi (applicants.phone)'],
        ];

        foreach ($candidates as $candidate) {
            if (blank($candidate['value'])) {
                continue;
            }

            $normalized = $this->phones->normalize((string) $candidate['value']);

            if ($normalized !== null) {
                return [
                    'name' => $applicant->name,
                    'raw_phone' => (string) $candidate['value'],
                    'phone' => $normalized,
                    'valid' => true,
                    'source' => $candidate['source'],
                    'warning' => null,
                ];
            }
        }

        $raw = filled($applicant->whatsapp) ? (string) $applicant->whatsapp : (filled($applicant->phone) ? (string) $applicant->phone : null);

        return [
            'name' => $applicant->name,
            'raw_phone' => $raw,
            'phone' => null,
            'valid' => false,
            'source' => filled($applicant->whatsapp) ? 'Profil Asesi (applicants.whatsapp)' : 'Profil Asesi (applicants.phone)',
            'warning' => 'Nomor WhatsApp Asesi tidak tersedia atau tidak valid. Minta Asesi memperbaiki nomor melalui pembaruan profil Asesi.',
        ];
    }

    public function canSendAdmin(User $user): bool
    {
        return $user->can('whatsapp.send.admin')
            && $user->hasAnyRole([UserRole::AdminLsp->value, UserRole::Superadmin->value]);
    }

    public function canSendAssessor(User $user): bool
    {
        return $user->can('whatsapp.send.assessor')
            && $user->hasRole(UserRole::Asesor->value)
            && $user->assessor !== null;
    }

    public function isAssessor(User $user): bool
    {
        return $user->hasRole(UserRole::Asesor->value) && $user->assessor !== null;
    }

    public function assignedRegistrations(User $user): Builder
    {
        $query = Registration::query();
        $assessorId = $user->assessor?->getKey();

        if (! $assessorId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $query) use ($assessorId): void {
            $query->whereHas('assessments', function (Builder $assessment) use ($assessorId): void {
                $assessment->where('assessor_id', $assessorId)
                    ->orWhere('lead_assessor_id', $assessorId);
            })->orWhereHas('scheduleApplicants.schedule.scheduleAssessors', function (Builder $assignment) use ($assessorId): void {
                $assignment->where('assessor_id', $assessorId)
                    ->whereIn('status', AssessorAssignmentStatus::activeValues());
            });
        });
    }

    public function sendableRegistrations(User $user): Builder
    {
        if ($this->canSendAdmin($user)) {
            return $this->scope->registrations($user);
        }

        if ($this->canSendAssessor($user)) {
            return $this->assignedRegistrations($user);
        }

        return Registration::query()->whereRaw('1 = 0');
    }

    public function canSendTo(User $user, Registration $registration): bool
    {
        if ($this->canSendAdmin($user)) {
            return $this->scope->registrations($user)->whereKey($registration->getKey())->exists();
        }

        if ($this->canSendAssessor($user)) {
            return $this->assignedRegistrations($user)->whereKey($registration->getKey())->exists();
        }

        return false;
    }

    public function scopeLogs(Builder $query, User $user): Builder
    {
        if ($this->canSendAdmin($user)) {
            return $query;
        }

        if ($this->canSendAssessor($user)) {
            return $query->where('sender_user_id', $user->getKey());
        }

        return $query->whereRaw('1 = 0');
    }

    public function visibleLogs(User $user): Builder
    {
        return $this->scopeLogs(\App\Modules\WhatsAppNotification\Models\WhatsAppNotificationLog::query(), $user);
    }
}
