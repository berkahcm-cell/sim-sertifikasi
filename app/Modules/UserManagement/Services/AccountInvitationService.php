<?php

namespace App\Modules\UserManagement\Services;

use App\Models\User;
use App\Modules\UserManagement\Models\AccountInvitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountInvitationService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    /**
     * Terbitkan undangan aktivasi akun dengan token acak sekali pakai.
     * Token mentah hanya dikirim melalui email; database menyimpan hash SHA-256.
     */
    public function issue(
        User $user,
        string $role,
        ?User $actor = null,
        ?string $context = null,
        ?Request $request = null,
    ): string {
        $request ??= request();
        $token = Str::random(64);
        $expiresAt = now()->addHours(max(1, (int) config('sim_serti.account_invitation_expiry_hours', 72)));

        AccountInvitation::query()
            ->where('user_id', $user->getKey())
            ->whereNull('accepted_at')
            ->update(['expires_at' => now()]);

        $invitation = AccountInvitation::create([
            'user_id' => $user->getKey(),
            'email' => $user->email,
            'role' => $role,
            'token_hash' => hash('sha256', $token),
            'context' => $context,
            'created_by' => $actor?->getKey(),
            'expires_at' => $expiresAt,
        ]);

        $url = route('account.activation.show', ['token' => $token]);

        Mail::raw(
            "Halo {$user->name},\n\n"
            ."Akun SIM-SERTI KOMSINDO Anda telah dibuat dengan role {$role}.\n"
            ."Aktifkan akun dan tentukan password Anda melalui tautan berikut:\n{$url}\n\n"
            ."Tautan berlaku sampai {$expiresAt->format('d-m-Y H:i')} (Asia/Jakarta) dan hanya dapat digunakan sekali.\n"
            ."Jika Anda tidak merasa diminta mendaftar, abaikan email ini.",
            function ($message) use ($user): void {
                $message->to($user->email, $user->name)
                    ->subject('Aktivasi Akun SIM-SERTI KOMSINDO');
            },
        );

        $this->audit->record(
            $actor,
            'account.invited',
            $user,
            null,
            [
                'email' => $user->email,
                'role' => $role,
                'context' => $context,
                'invitation_id' => $invitation->getKey(),
                'expires_at' => $expiresAt->toIso8601String(),
            ],
            "Undangan aktivasi akun {$role} dikirim ke {$user->email}.",
            $request,
        );

        return $token;
    }

    public function findValid(string $token): ?AccountInvitation
    {
        if ($token === '') {
            return null;
        }

        $invitation = AccountInvitation::query()
            ->with('user')
            ->where('token_hash', hash('sha256', $token))
            ->first();

        return $invitation && $invitation->isValid() ? $invitation : null;
    }

    public function accept(string $token, string $password, Request $request): User
    {
        $invitation = $this->findValid($token);

        if (! $invitation) {
            throw ValidationException::withMessages([
                'token' => 'Tautan aktivasi tidak valid, sudah kedaluwarsa, atau sudah digunakan.',
            ]);
        }

        return DB::transaction(function () use ($invitation, $password, $request): User {
            /** @var AccountInvitation $locked */
            $locked = AccountInvitation::query()->whereKey($invitation->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isValid()) {
                throw ValidationException::withMessages([
                    'token' => 'Tautan aktivasi tidak valid, sudah kedaluwarsa, atau sudah digunakan.',
                ]);
            }

            $user = User::query()->whereKey($locked->user_id)->lockForUpdate()->firstOrFail();

            $user->forceFill([
                'password' => Hash::make($password),
                'is_active' => true,
                'email_verified_at' => now(),
            ])->save();

            if (! $user->hasRole($locked->role)) {
                if ($user->roles()->exists()) {
                    throw ValidationException::withMessages([
                        'token' => 'Role akun tidak sesuai dengan undangan aktivasi.',
                    ]);
                }

                $user->assignRole($locked->role);
            }

            $locked->forceFill(['accepted_at' => now()])->save();

            $this->audit->record(
                $user,
                'account.activated',
                $user,
                ['is_active' => false, 'email_verified_at' => null],
                [
                    'is_active' => true,
                    'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                    'role' => $locked->role,
                    'invitation_id' => $locked->getKey(),
                ],
                "Akun {$user->email} diaktifkan melalui undangan.",
                $request,
            );

            return $user->fresh();
        });
    }
}
