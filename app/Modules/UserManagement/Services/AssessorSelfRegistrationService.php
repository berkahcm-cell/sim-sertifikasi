<?php

namespace App\Modules\UserManagement\Services;

use App\Enums\AssessorStatus;
use App\Models\User;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use App\Modules\UserManagement\Mail\AssessorRegistrationVerificationMail;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorRegistrationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AssessorSelfRegistrationService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ApplicationSettingsService $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function register(array $data, Request $request): AssessorRegistrationRequest
    {
        $nationalId = preg_replace('/\s+/', '', (string) $data['national_id']) ?? (string) $data['national_id'];
        $email = strtolower(trim((string) $data['email']));
        $hours = $this->verificationHours();

        $this->ensureNoActiveDuplicates($nationalId, $email);

        $registration = AssessorRegistrationRequest::create([
            'uuid' => (string) Str::uuid(),
            'name' => trim((string) $data['name']),
            'title' => $this->nullableString($data['title'] ?? null),
            'national_id' => $nationalId,
            'competency_field' => $this->nullableString($data['competency_field'] ?? null),
            'certificate_number' => $this->nullableString($data['certificate_number'] ?? null),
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
            'assessor.registration_submitted',
            $registration->getMorphClass(),
            $registration->getKey(),
            null,
            [
                'registration_uuid' => $registration->uuid,
                'email' => $registration->email,
                'national_id_masked' => $this->maskNationalId($registration->national_id),
                'status' => $registration->status,
                'expires_at' => $registration->expires_at?->toIso8601String(),
            ],
            'Permintaan registrasi akun asesor diterima dan menunggu verifikasi email.',
            $request,
        );

        return $registration->fresh();
    }

    /**
     * @return array{user: User, assessor: Assessor, registration: AssessorRegistrationRequest}
     */
    public function verify(AssessorRegistrationRequest $registration, Request $request): array
    {
        if ($registration->isVerified() && $registration->user && $registration->assessor) {
            return [
                'user' => $registration->user,
                'assessor' => $registration->assessor,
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
     * @return array{user: User, assessor: Assessor, registration: AssessorRegistrationRequest}
     */
    public function verifyByAdmin(AssessorRegistrationRequest $registration, User $actor, Request $request): array
    {
        if ($registration->isVerified() && $registration->user && $registration->assessor) {
            return [
                'user' => $registration->user,
                'assessor' => $registration->assessor,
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

    public function resendVerification(AssessorRegistrationRequest $registration, User $actor, Request $request): bool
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
            'assessor.registration_verification_resent',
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
                ? 'Email verifikasi pendaftaran akun asesor dikirim ulang.'
                : 'Permintaan kirim ulang email verifikasi asesor dicatat, namun pengiriman gagal.',
            $request,
        );

        return $sent;
    }

    public function reject(AssessorRegistrationRequest $registration, User $actor, string $reason, Request $request): void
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
            'assessor.registration_rejected',
            $registration,
            ['status' => 'pending_verification'],
            [
                'registration_uuid' => $registration->uuid,
                'email' => $registration->email,
                'status' => 'rejected',
                'reason' => $reason,
            ],
            'Pendaftaran akun asesor ditolak oleh admin.',
            $request,
        );
    }

    /**
     * @return array{user: User, assessor: Assessor, registration: AssessorRegistrationRequest}
     */
    private function completeVerification(
        AssessorRegistrationRequest $registration,
        ?User $actor,
        Request $request,
        string $method,
    ): array {
        return DB::transaction(function () use ($registration, $actor, $request, $method): array {
            /** @var AssessorRegistrationRequest $locked */
            $locked = AssessorRegistrationRequest::query()->whereKey($registration->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isVerified() && $locked->user && $locked->assessor) {
                return [
                    'user' => $locked->user,
                    'assessor' => $locked->assessor,
                    'registration' => $locked,
                ];
            }

            if (! $locked->isPending() || $locked->isExpired()) {
                throw ValidationException::withMessages([
                    'verification' => 'Permintaan registrasi tidak dapat diverifikasi lagi.',
                ]);
            }

            $this->ensureNoActiveDuplicates($locked->national_id, $locked->email, $locked->getKey());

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
            $user->syncRoles(['asesor']);

            $assessor = Assessor::create([
                'user_id' => $user->getKey(),
                'registration_number' => $this->generateRegistrationNumber(),
                'name' => $locked->name,
                'title' => $locked->title,
                'competency_field' => $locked->competency_field,
                'email' => $locked->email,
                'phone' => $locked->phone,
                'national_id' => $locked->national_id,
                'address' => $locked->address,
                'certificate_number' => $locked->certificate_number,
                'status' => AssessorStatus::Active,
                'is_active' => true,
                'notes' => 'Terdaftar melalui pendaftaran akun asesor mandiri ('.$locked->uuid.').',
            ]);

            $locked->forceFill([
                'status' => 'verified',
                'verified_at' => now(),
                'verified_by' => $actor?->getKey(),
                'verification_method' => $method,
                'user_id' => $user->getKey(),
                'assessor_id' => $assessor->getKey(),
            ])->save();

            $this->audit->record(
                $actor ?? $user,
                'assessor.registration_verified',
                $user,
                null,
                [
                    'user_id' => $user->getKey(),
                    'assessor_id' => $assessor->getKey(),
                    'registration_uuid' => $locked->uuid,
                    'registration_number' => $assessor->registration_number,
                    'role' => 'asesor',
                    'verification_method' => $method,
                    'verified_by' => $actor?->getKey(),
                    'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                ],
                $method === 'admin'
                    ? 'Pendaftaran akun asesor diverifikasi secara manual oleh admin.'
                    : 'Email pendaftaran asesor terverifikasi; akun aktif dan profil asesor dibuat.',
                $request,
            );

            return [
                'user' => $user,
                'assessor' => $assessor,
                'registration' => $locked->fresh(),
            ];
        });
    }

    private function sendVerificationEmail(AssessorRegistrationRequest $registration): bool
    {
        $notification = $this->settings->notification();
        $verificationUrl = URL::temporarySignedRoute(
            'register.asesor.verify',
            $registration->expires_at,
            ['registration' => $registration->uuid],
        );

        $prefix = trim((string) $notification['subject_prefix']);
        $subject = trim((string) $notification['assessor_registration_email_subject']);
        $mailSubject = trim($prefix !== '' ? $prefix.' '.$subject : $subject);

        try {
            Mail::to($registration->email, $registration->name)->send(new AssessorRegistrationVerificationMail(
                registration: $registration,
                verificationUrl: $verificationUrl,
                mailSubject: $mailSubject,
                intro: (string) $notification['assessor_registration_email_intro'],
                footer: (string) $notification['email_footer'],
                appName: (string) config('app.name', 'SIM-SERTI KOMSINDO'),
            ));

            $registration->forceFill(['verification_sent_at' => now()])->save();

            return true;
        } catch (Throwable $exception) {
            Log::warning('Gagal mengirim email verifikasi pendaftaran akun asesor.', [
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

    private function generateRegistrationNumber(): string
    {
        $date = now()->format('Ymd');

        for ($attempt = 0; $attempt < 25; $attempt++) {
            $number = sprintf('ASR-%s-%06d', $date, random_int(100000, 999999));

            if (! Assessor::withTrashed()->where('registration_number', $number)->exists()) {
                return $number;
            }
        }

        throw new RuntimeException('Nomor registrasi asesor unik tidak dapat dibuat.');
    }

    private function ensureNoActiveDuplicates(string $nationalId, string $email, ?int $ignoreRegistrationId = null): void
    {
        $messages = [];

        $nationalIdExists = Assessor::withTrashed()->where('national_id', $nationalId)->exists();
        $pendingNationalId = AssessorRegistrationRequest::query()
            ->where('national_id', $nationalId)
            ->where('status', 'pending_verification')
            ->where('expires_at', '>', now())
            ->when($ignoreRegistrationId, fn ($query) => $query->whereKeyNot($ignoreRegistrationId))
            ->exists();

        if ($nationalIdExists || $pendingNationalId) {
            $messages['national_id'] = 'NIK sudah terdaftar atau sedang menunggu verifikasi.';
        }

        $emailExists = User::withTrashed()->whereRaw('lower(email) = ?', [$email])->exists()
            || Assessor::withTrashed()->whereRaw('lower(email) = ?', [$email])->exists();
        $pendingEmail = AssessorRegistrationRequest::query()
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

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function maskNationalId(string $nationalId): string
    {
        return str_repeat('*', max(strlen($nationalId) - 4, 0)).substr($nationalId, -4);
    }
}
