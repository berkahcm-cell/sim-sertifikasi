<?php

namespace App\Modules\Applicants\Services;

use App\Enums\EntityStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Mail\ApplicantRegistrationVerificationMail;
use App\Modules\Applicants\Models\ApplicantRegistrationRequest;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ApplicantSelfRegistrationService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ApplicantProfileStatusService $statuses,
        private readonly ApplicationSettingsService $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function register(array $data, Request $request): ApplicantRegistrationRequest
    {
        $nik = preg_replace('/\s+/', '', (string) $data['nik']) ?? (string) $data['nik'];
        $email = strtolower(trim((string) $data['email']));
        $hours = $this->verificationHours();

        $this->ensureNoActiveDuplicates($nik, $email);

        $registration = ApplicantRegistrationRequest::create([
            'uuid' => (string) Str::uuid(),
            'name' => trim((string) $data['name']),
            'nik' => $nik,
            'birth_place' => trim((string) $data['birth_place']),
            'birth_date' => $data['birth_date'],
            'gender' => strtoupper((string) $data['gender']),
            'email' => $email,
            'phone' => trim((string) $data['phone']),
            'address' => trim((string) $data['address']),
            'password' => Hash::make((string) $data['password']),
            'terms_accepted_at' => now(),
            'status' => 'pending_verification',
            'verification_sent_at' => null,
            'expires_at' => now()->addHours($hours),
            'ip_hash' => $request->ip() ? hash('sha256', $request->ip()) : null,
            'user_agent_hash' => $request->userAgent() ? hash('sha256', (string) $request->userAgent()) : null,
        ]);

        $this->sendVerificationEmail($registration);

        $this->audit->recordEvent(
            null,
            'applicant.registration_submitted',
            $registration->getMorphClass(),
            $registration->getKey(),
            null,
            [
                'registration_uuid' => $registration->uuid,
                'email' => $registration->email,
                'nik_masked' => $this->maskNik($registration->nik),
                'status' => $registration->status,
                'expires_at' => $registration->expires_at?->toIso8601String(),
            ],
            'Permintaan registrasi akun asesi diterima dan menunggu verifikasi email.',
            $request,
        );

        return $registration->fresh();
    }

    /**
     * @return array{user: User, applicant: Applicant, registration: ApplicantRegistrationRequest}
     */
    public function verify(ApplicantRegistrationRequest $registration, Request $request): array
    {
        if ($registration->isVerified() && $registration->user && $registration->applicant) {
            return [
                'user' => $registration->user,
                'applicant' => $registration->applicant,
                'registration' => $registration,
            ];
        }

        if (! $registration->isPending()) {
            throw ValidationException::withMessages([
                'verification' => 'Permintaan registrasi tidak berada pada status menunggu verifikasi.',
            ]);
        }

        if ($registration->isExpired()) {
            $registration->forceFill(['status' => 'expired'])->save();

            throw ValidationException::withMessages([
                'verification' => 'Tautan verifikasi sudah kedaluwarsa. Silakan lakukan pendaftaran ulang.',
            ]);
        }

        return $this->completeVerification($registration, null, $request, 'email_link');
    }

    /**
     * Verifikasi manual oleh Superadmin / Admin LSP / Admin TUK.
     *
     * @return array{user: User, applicant: Applicant, registration: ApplicantRegistrationRequest}
     */
    public function verifyByAdmin(ApplicantRegistrationRequest $registration, User $actor, Request $request): array
    {
        if ($registration->isVerified() && $registration->user && $registration->applicant) {
            return [
                'user' => $registration->user,
                'applicant' => $registration->applicant,
                'registration' => $registration,
            ];
        }

        if (! $registration->isPending()) {
            throw ValidationException::withMessages([
                'verification' => 'Hanya pendaftaran berstatus menunggu verifikasi yang dapat diverifikasi.',
            ]);
        }

        if ($registration->isExpired()) {
            $registration->forceFill(['status' => 'expired'])->save();

            throw ValidationException::withMessages([
                'verification' => 'Tautan verifikasi sudah kedaluwarsa. Kirim ulang email verifikasi terlebih dahulu.',
            ]);
        }

        return $this->completeVerification($registration, $actor, $request, 'admin');
    }

    public function resendVerification(ApplicantRegistrationRequest $registration, User $actor, Request $request): bool
    {
        if ($registration->isVerified()) {
            throw ValidationException::withMessages([
                'verification' => 'Pendaftaran ini sudah terverifikasi; email verifikasi tidak perlu dikirim ulang.',
            ]);
        }

        if ($registration->isRejected()) {
            throw ValidationException::withMessages([
                'verification' => 'Pendaftaran ini sudah ditolak; email verifikasi tidak dapat dikirim ulang.',
            ]);
        }

        $registration->forceFill([
            'status' => 'pending_verification',
            'expires_at' => now()->addHours($this->verificationHours()),
            'resend_count' => ((int) $registration->resend_count) + 1,
        ])->save();

        $sent = $this->sendVerificationEmail($registration->fresh());

        $this->audit->record(
            $actor,
            'applicant.registration_verification_resent',
            $registration,
            null,
            [
                'registration_uuid' => $registration->uuid,
                'email' => $registration->email,
                'status' => $registration->status,
                'expires_at' => $registration->expires_at?->toIso8601String(),
                'resend_count' => $registration->resend_count,
                'email_sent' => $sent,
            ],
            $sent
                ? 'Email verifikasi pendaftaran akun dikirim ulang.'
                : 'Permintaan kirim ulang email verifikasi dicatat, namun pengiriman gagal.',
            $request,
        );

        return $sent;
    }

    public function reject(ApplicantRegistrationRequest $registration, User $actor, string $reason, Request $request): void
    {
        if ($registration->isVerified()) {
            throw ValidationException::withMessages([
                'verification' => 'Pendaftaran yang sudah terverifikasi tidak dapat ditolak.',
            ]);
        }

        if ($registration->isRejected()) {
            throw ValidationException::withMessages([
                'verification' => 'Pendaftaran ini sudah ditolak sebelumnya.',
            ]);
        }

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        $registration->forceFill([
            'status' => 'rejected',
            'rejected_at' => now(),
            'rejected_by' => $actor->getKey(),
            'rejection_reason' => $reason,
        ])->save();

        $this->audit->record(
            $actor,
            'applicant.registration_rejected',
            $registration,
            ['status' => 'pending_verification'],
            [
                'registration_uuid' => $registration->uuid,
                'email' => $registration->email,
                'status' => 'rejected',
                'reason' => $reason,
            ],
            'Pendaftaran akun asesi ditolak oleh admin.',
            $request,
        );
    }

    /**
     * @return array{user: User, applicant: Applicant, registration: ApplicantRegistrationRequest}
     */
    private function completeVerification(
        ApplicantRegistrationRequest $registration,
        ?User $actor,
        Request $request,
        string $method,
    ): array {
        return DB::transaction(function () use ($registration, $actor, $request, $method): array {
            /** @var ApplicantRegistrationRequest $locked */
            $locked = ApplicantRegistrationRequest::query()->whereKey($registration->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isVerified() && $locked->user && $locked->applicant) {
                return [
                    'user' => $locked->user,
                    'applicant' => $locked->applicant,
                    'registration' => $locked,
                ];
            }

            if (! $locked->isPending() || $locked->isExpired()) {
                throw ValidationException::withMessages([
                    'verification' => 'Permintaan registrasi tidak dapat diverifikasi lagi.',
                ]);
            }

            $this->ensureNoActiveDuplicates($locked->nik, $locked->email, $locked->getKey());

            $user = User::create([
                'name' => $locked->name,
                'email' => $locked->email,
                'phone' => $locked->phone,
                'password' => $locked->password,
                'is_active' => true,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            // Role selalu ditentukan server; permintaan publik tidak pernah
            // membawa atau memilih role.
            $user->syncRoles(['asesi']);

            $applicant = Applicant::create([
                'user_id' => $user->getKey(),
                'nik' => $locked->nik,
                'name' => $locked->name,
                'email' => $locked->email,
                'phone' => $locked->phone,
                'gender' => $locked->gender,
                'birth_place' => $locked->birth_place,
                'birth_date' => $locked->birth_date,
                'address' => $locked->address,
                'citizenship' => 'WNI',
                'status' => EntityStatus::Active,
                'is_active' => true,
            ]);

            $this->statuses->refresh($applicant, true, true);

            $locked->forceFill([
                'status' => 'verified',
                'verified_at' => now(),
                'verified_by' => $actor?->getKey(),
                'verification_method' => $method,
                'user_id' => $user->getKey(),
                'applicant_id' => $applicant->getKey(),
            ])->save();

            $this->audit->record(
                $actor ?? $user,
                'applicant.registration_verified',
                $user,
                null,
                [
                    'user_id' => $user->getKey(),
                    'applicant_id' => $applicant->getKey(),
                    'registration_uuid' => $locked->uuid,
                    'role' => 'asesi',
                    'verification_method' => $method,
                    'verified_by' => $actor?->getKey(),
                    'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                ],
                $method === 'admin'
                    ? 'Pendaftaran akun asesi diverifikasi secara manual oleh admin.'
                    : 'Email pendaftaran asesi terverifikasi; akun aktif dan profil asesi dibuat.',
                $request,
            );

            return [
                'user' => $user,
                'applicant' => $applicant,
                'registration' => $locked->fresh(),
            ];
        });
    }

    private function sendVerificationEmail(ApplicantRegistrationRequest $registration): bool
    {
        $notification = $this->settings->notification();
        $verificationUrl = URL::temporarySignedRoute(
            'register.asesi.verify',
            $registration->expires_at,
            ['registration' => $registration->uuid],
        );

        $prefix = trim((string) $notification['subject_prefix']);
        $subject = trim((string) $notification['registration_email_subject']);
        $mailSubject = trim($prefix !== '' ? $prefix.' '.$subject : $subject);

        try {
            Mail::to($registration->email, $registration->name)->send(new ApplicantRegistrationVerificationMail(
                registration: $registration,
                verificationUrl: $verificationUrl,
                mailSubject: $mailSubject,
                intro: (string) $notification['registration_email_intro'],
                footer: (string) $notification['email_footer'],
                appName: (string) config('app.name', 'SIM-SERTI KOMSINDO'),
            ));

            $registration->forceFill(['verification_sent_at' => now()])->save();

            return true;
        } catch (Throwable $exception) {
            Log::warning('Gagal mengirim email verifikasi pendaftaran akun.', [
                'registration_uuid' => $registration->uuid,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    private function verificationHours(): int
    {
        return max(1, (int) $this->settings->notification()['registration_verification_hours']);
    }

    private function ensureNoActiveDuplicates(string $nik, string $email, ?int $ignoreRegistrationId = null): void
    {
        $messages = [];

        $nikExists = Applicant::withTrashed()->where('nik', $nik)->exists();
        $pendingNik = ApplicantRegistrationRequest::query()
            ->where('nik', $nik)
            ->where('status', 'pending_verification')
            ->where('expires_at', '>', now())
            ->when($ignoreRegistrationId, fn ($query) => $query->whereKeyNot($ignoreRegistrationId))
            ->exists();

        if ($nikExists || $pendingNik) {
            $messages['nik'] = 'NIK sudah terdaftar atau sedang menunggu verifikasi.';
        }

        $emailExists = User::withTrashed()->whereRaw('lower(email) = ?', [$email])->exists()
            || Applicant::withTrashed()->whereRaw('lower(email) = ?', [$email])->exists();
        $pendingEmail = ApplicantRegistrationRequest::query()
            ->whereRaw('lower(email) = ?', [$email])
            ->where('status', 'pending_verification')
            ->where('expires_at', '>', now())
            ->when($ignoreRegistrationId, fn ($query) => $query->whereKeyNot($ignoreRegistrationId))
            ->exists();

        if ($emailExists || $pendingEmail) {
            $messages['email'] = 'Email sudah terdaftar atau sedang menunggu verifikasi.';
        }

        if ($messages !== []) {
            throw ValidationException::withMessages($messages);
        }
    }

    private function maskNik(string $nik): string
    {
        return str_repeat('*', max(strlen($nik) - 4, 0)).substr($nik, -4);
    }
}
