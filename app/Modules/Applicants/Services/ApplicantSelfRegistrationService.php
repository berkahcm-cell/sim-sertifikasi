<?php

namespace App\Modules\Applicants\Services;

use App\Enums\EntityStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Models\ApplicantRegistrationRequest;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApplicantSelfRegistrationService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ApplicantProfileStatusService $statuses,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function register(array $data, Request $request): ApplicantRegistrationRequest
    {
        $nik = preg_replace('/\s+/', '', (string) $data['nik']) ?? (string) $data['nik'];
        $email = strtolower(trim((string) $data['email']));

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
            'verification_sent_at' => now(),
            'expires_at' => now()->addHours(max(1, (int) config('sim_serti.applicant_registration_verification_hours', 24))),
            'ip_hash' => $request->ip() ? hash('sha256', $request->ip()) : null,
            'user_agent_hash' => $request->userAgent() ? hash('sha256', (string) $request->userAgent()) : null,
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'register.asesi.verify',
            $registration->expires_at,
            ['registration' => $registration->uuid],
        );

        Mail::raw(
            "Halo {$registration->name},\n\n"
            ."Terima kasih telah mendaftar akun Asesi SIM-SERTI KOMSINDO.\n"
            ."Verifikasi email Anda melalui tautan berikut sebelum akun dibuat dan diaktifkan:\n{$verificationUrl}\n\n"
            ."Tautan berlaku sampai {$registration->expires_at?->format('d-m-Y H:i')} (Asia/Jakarta).\n"
            ."Registrasi akun ini belum merupakan pendaftaran sertifikasi.\n"
            ."Jika Anda tidak merasa melakukan pendaftaran, abaikan email ini.",
            function ($message) use ($registration): void {
                $message->to($registration->email, $registration->name)
                    ->subject('Verifikasi Email Pendaftaran Asesi SIM-SERTI KOMSINDO');
            },
        );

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

        return $registration;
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

        return DB::transaction(function () use ($registration, $request): array {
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
                'user_id' => $user->getKey(),
                'applicant_id' => $applicant->getKey(),
            ])->save();

            $this->audit->record(
                $user,
                'applicant.registration_verified',
                $user,
                null,
                [
                    'user_id' => $user->getKey(),
                    'applicant_id' => $applicant->getKey(),
                    'registration_uuid' => $locked->uuid,
                    'role' => 'asesi',
                    'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                ],
                'Email pendaftaran asesi terverifikasi; akun aktif dan profil asesi dibuat.',
                $request,
            );

            return [
                'user' => $user,
                'applicant' => $applicant,
                'registration' => $locked->fresh(),
            ];
        });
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
