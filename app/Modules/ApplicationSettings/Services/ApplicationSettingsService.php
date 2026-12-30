<?php

namespace App\Modules\ApplicationSettings\Services;

use App\Models\SystemSetting;
use App\Models\User;
use App\Modules\Certification\Models\CertificateSetting;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/**
 * Layanan terpusat Pengaturan Aplikasi (Sprint 23A).
 *
 * Nilai disimpan di tabel `system_settings` yang sudah ada sejak Sprint 02.
 * Semua pembacaan memiliki fallback ke config lama sehingga instalasi yang
 * belum mengisi pengaturan tetap berperilaku sama seperti sebelumnya.
 */
class ApplicationSettingsService
{
    public const GROUP_IDENTITY = 'identity';

    public const GROUP_NUMBERING = 'numbering';

    public const GROUP_ASSESSMENT = 'assessment';

    public const GROUP_NOTIFICATION = 'notification';

    public const GROUP_LOCALE = 'locale';

    public const LOGO_DISK = 'local';

    public const LOGO_DIRECTORY = 'application-settings';

    public function __construct(private readonly AuditLogService $audit) {}

    /**
     * @return array<string, string|null>
     */
    private function values(): array
    {
        try {
            return SystemSetting::query()->pluck('value', 'key')->all();
        } catch (\Throwable) {
            return [];
        }
    }

    private function value(array $values, string $key, mixed $default = null): mixed
    {
        $value = $values[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    /**
     * @return array<string, mixed>
     */
    public function identity(): array
    {
        $values = $this->values();

        $identity = [
            'app_name' => (string) $this->value($values, 'app_name', config('app.name', 'SIM-SERTI KOMSINDO')),
            'lsp_name' => (string) $this->value($values, 'lsp_name', $this->value($values, 'certificate_organization_name', config('sim_serti.organization', 'LSP Komsindo'))),
            'lsp_code' => (string) $this->value($values, 'lsp_code', config('sim_serti.certificate_organization_code', 'KOMSINDO')),
            'lsp_address' => (string) $this->value($values, 'lsp_address', config('sim_serti.certificate_organization_address', 'Alamat LSP belum diatur.')),
            'lsp_contact' => (string) $this->value($values, 'lsp_contact', config('sim_serti.certificate_organization_contact', 'Kontak LSP belum diatur.')),
            'lsp_email' => (string) $this->value($values, 'lsp_email', config('mail.from.address', '')),
            'lsp_website' => (string) $this->value($values, 'lsp_website', config('sim_serti.certificate_organization_website', '')),
            'lsp_logo_path' => $this->value($values, 'lsp_logo_path', null),
            'app_footer_text' => (string) $this->value($values, 'app_footer_text', 'Sistem Informasi Manajemen Sertifikasi Kompetensi'),
            'default_timezone' => (string) $this->value($values, 'default_timezone', config('app.timezone', 'Asia/Jakarta')),
            'default_locale' => (string) $this->value($values, 'default_locale', config('app.locale', 'id')),
            'default_currency' => (string) $this->value($values, 'default_currency', config('sim_serti.currency', 'IDR')),
        ];

        $identity['logo_url'] = $this->logoUrl($identity['lsp_logo_path']);

        return $identity;
    }

    public function logoUrl(?string $path): ?string
    {
        if (! is_string($path) || $path === '' || ! Route::has('app.logo')) {
            return null;
        }

        try {
            if (! Storage::disk(self::LOGO_DISK)->exists($path)) {
                return null;
            }

            return route('app.logo').'?v='.substr(md5($path), 0, 8);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function numbering(): array
    {
        $values = $this->values();

        return [
            'registration_number_prefix' => (string) $this->value($values, 'registration_number_prefix', config('sim_serti.registration_number.prefix', 'REG')),
            'registration_number_organization_code' => (string) $this->value($values, 'registration_number_organization_code', config('sim_serti.registration_number.organization_code', 'KOM')),
            'registration_number_format' => (string) $this->value($values, 'registration_number_format', config('sim_serti.registration_number.format', 'REG/{org}/{year}/{sequence}')),
            'registration_number_sequence_length' => (int) $this->value($values, 'registration_number_sequence_length', (int) config('sim_serti.registration_number.sequence_length', 6)),
            'invoice_number_prefix' => (string) $this->value($values, 'invoice_number_prefix', config('sim_serti.invoice_number_prefix', 'INV')),
            'invoice_number_format' => (string) $this->value($values, 'invoice_number_format', config('sim_serti.invoice_number_format', '{prefix}/{year}/{sequence}')),
            'invoice_number_sequence_length' => (int) $this->value($values, 'invoice_number_sequence_length', (int) config('sim_serti.invoice_number_sequence_length', 6)),
            'payment_number_prefix' => (string) $this->value($values, 'payment_number_prefix', config('sim_serti.payment_number_prefix', 'PAY')),
            'payment_number_format' => (string) $this->value($values, 'payment_number_format', config('sim_serti.payment_number_format', '{prefix}/{year}/{sequence}')),
            'payment_number_sequence_length' => (int) $this->value($values, 'payment_number_sequence_length', (int) config('sim_serti.payment_number_sequence_length', 6)),
            'assessment_admin_organization_code' => (string) $this->value($values, 'assessment_admin_organization_code', config('sim_serti.assessment_admin.numbering.organization_code', 'KOM')),
            'assessment_admin_sequence_length' => (int) $this->value($values, 'assessment_admin_sequence_length', (int) config('sim_serti.assessment_admin.numbering.sequence_length', 5)),
            'assessment_admin_number_format' => (string) $this->value($values, 'assessment_admin_number_format', config('sim_serti.assessment_admin.numbering.format', '{prefix}/{org}/{year}/{sequence}')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function assessment(): array
    {
        $values = $this->values();

        return [
            'internal_label' => (string) $this->value($values, 'assessment_admin_internal_label', config('sim_serti.assessment_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO')),
            'draft_label' => (string) $this->value($values, 'assessment_admin_draft_label', config('sim_serti.assessment_admin.draft_label', 'DRAFT')),
            'license_number' => (string) $this->value($values, 'assessment_admin_license_number', config('sim_serti.assessment_admin.organization_license_number', '')),
            'footer_text' => (string) $this->value($values, 'assessment_admin_footer_text', ''),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function notification(): array
    {
        $values = $this->values();
        $mailer = (string) $this->value($values, 'mail_mailer', config('mail.default', 'log'));
        $encryption = (string) $this->value($values, 'mail_encryption', config('mail.mailers.smtp.encryption', '') ?? '');
        $password = $this->decryptSecret($this->value($values, 'mail_password', null));

        return [
            'email_enabled' => $this->bool($values, 'notification_email_enabled', (bool) config('sim_serti.notification_email_enabled', true)),
            'database_enabled' => $this->bool($values, 'notification_database_enabled', true),
            'mailer' => $mailer !== '' ? $mailer : 'log',
            'host' => (string) $this->value($values, 'mail_host', config('mail.mailers.smtp.host', '127.0.0.1')),
            'port' => (int) $this->value($values, 'mail_port', (int) config('mail.mailers.smtp.port', 587)),
            'encryption' => $encryption,
            'username' => (string) $this->value($values, 'mail_username', config('mail.mailers.smtp.username', '') ?? ''),
            'password_configured' => $password !== null && $password !== '',
            'mail_from_name' => (string) $this->value($values, 'mail_from_name', config('mail.from.name', 'SIM-SERTI KOMSINDO')),
            'mail_from_address' => (string) $this->value($values, 'mail_from_address', config('mail.from.address', 'no-reply@simserti.local')),
            'subject_prefix' => (string) $this->value($values, 'notification_subject_prefix', '[SIM-SERTI KOMSINDO]'),
            'email_footer' => (string) $this->value($values, 'notification_email_footer', 'Email ini dikirim otomatis oleh '.config('sim_serti.organization', 'LSP Komsindo').'.'),
            'registration_verification_hours' => max(1, (int) $this->value($values, 'applicant_registration_verification_hours', (int) config('sim_serti.applicant_registration_verification_hours', 24))),
            'registration_email_subject' => (string) $this->value($values, 'applicant_registration_email_subject', 'Verifikasi Email Pendaftaran Akun Asesi'),
            'registration_email_intro' => (string) $this->value(
                $values,
                'applicant_registration_email_intro',
                'Terima kasih telah mendaftar akun Asesi. Klik tombol di bawah ini untuk memverifikasi alamat email Anda sebelum akun dibuat dan diaktifkan.',
            ),
            'assessor_registration_email_subject' => (string) $this->value($values, 'assessor_registration_email_subject', 'Verifikasi Email Pendaftaran Akun Asesor'),
            'assessor_registration_email_intro' => (string) $this->value(
                $values,
                'assessor_registration_email_intro',
                'Terima kasih telah mendaftar akun Asesor. Klik tombol di bawah ini untuk memverifikasi alamat email Anda sebelum akun dan profil asesor dibuat serta diaktifkan.',
            ),
        ];
    }

    private function decryptSecret(mixed $encrypted): ?string
    {
        if (! is_string($encrypted) || $encrypted === '') {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (\Throwable) {
            return null;
        }
    }

    private function bool(array $values, string $key, bool $default): bool
    {
        if (! array_key_exists($key, $values) || $values[$key] === null || $values[$key] === '') {
            return $default;
        }

        return filter_var($values[$key], FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Terapkan identitas dan email ke config runtime agar seluruh layar,
     * laporan, notifikasi, dan generator memakai nilai terbaru.
     */
    public function applyRuntimeConfiguration(): void
    {
        $identity = $this->identity();
        $notification = $this->notification();
        $assessment = $this->assessment();

        config([
            'app.name' => $identity['app_name'],
            'sim_serti.organization' => $identity['lsp_name'],
            'sim_serti.currency' => $identity['default_currency'],
            'sim_serti.certificate_organization_name' => $identity['lsp_name'],
            'sim_serti.certificate_organization_address' => $identity['lsp_address'],
            'sim_serti.certificate_organization_contact' => $identity['lsp_contact'],
            'sim_serti.certificate_organization_website' => $identity['lsp_website'],
            'sim_serti.certificate_organization_code' => $identity['lsp_code'],
            'sim_serti.reports.organization_name' => $identity['lsp_name'],
            'sim_serti.reports.organization_address' => $identity['lsp_address'],
            'sim_serti.reports.organization_contact' => $identity['lsp_contact'],
            'sim_serti.assessment_admin.organization_name' => $identity['lsp_name'],
            'sim_serti.assessment_admin.organization_address' => $identity['lsp_address'],
            'sim_serti.assessment_admin.organization_contact' => $identity['lsp_contact'],
            'sim_serti.assessment_admin.organization_license_number' => $assessment['license_number'] !== '' ? $assessment['license_number'] : null,
            'sim_serti.assessment_admin.internal_label' => $assessment['internal_label'],
            'sim_serti.assessment_admin.draft_label' => $assessment['draft_label'],
            'sim_serti.notification_email_enabled' => $notification['email_enabled'],
            'mail.default' => $notification['mailer'],
            'mail.mailers.smtp.host' => $notification['host'],
            'mail.mailers.smtp.port' => $notification['port'],
            'mail.mailers.smtp.encryption' => $notification['encryption'] !== '' ? $notification['encryption'] : null,
            'mail.mailers.smtp.username' => $notification['username'] !== '' ? $notification['username'] : null,
            'mail.mailers.smtp.password' => $this->decryptSecret($this->values()['mail_password'] ?? null),
            'mail.from.name' => $notification['mail_from_name'],
            'mail.from.address' => $notification['mail_from_address'],
            'sim_serti.applicant_registration_verification_hours' => $notification['registration_verification_hours'],
            'sim_serti.applicant_registration_email_subject' => $notification['registration_email_subject'],
            'sim_serti.applicant_registration_email_intro' => $notification['registration_email_intro'],
            'sim_serti.assessor_registration_email_subject' => $notification['assessor_registration_email_subject'],
            'sim_serti.assessor_registration_email_intro' => $notification['assessor_registration_email_intro'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateIdentity(array $data, User $actor, Request $request): void
    {
        DB::transaction(function () use ($data, $actor, $request): void {
            $old = $this->identity();
            $attributes = [
                'app_name' => ['value' => trim((string) $data['app_name']), 'type' => 'string', 'group' => self::GROUP_IDENTITY, 'description' => 'Nama aplikasi.', 'is_public' => true],
                'lsp_name' => ['value' => trim((string) $data['lsp_name']), 'type' => 'string', 'group' => self::GROUP_IDENTITY, 'description' => 'Nama lembaga sertifikasi profesi.', 'is_public' => true],
                'lsp_code' => ['value' => strtoupper(trim((string) $data['lsp_code'])), 'type' => 'string', 'group' => self::GROUP_IDENTITY, 'description' => 'Kode organisasi LSP.', 'is_public' => true],
                'lsp_address' => ['value' => trim((string) $data['lsp_address']), 'type' => 'text', 'group' => self::GROUP_IDENTITY, 'description' => 'Alamat LSP.', 'is_public' => true],
                'lsp_contact' => ['value' => trim((string) $data['lsp_contact']), 'type' => 'string', 'group' => self::GROUP_IDENTITY, 'description' => 'Kontak LSP.', 'is_public' => true],
                'lsp_email' => ['value' => trim((string) ($data['lsp_email'] ?? '')) ?: null, 'type' => 'string', 'group' => self::GROUP_IDENTITY, 'description' => 'Email LSP.', 'is_public' => true],
                'lsp_website' => ['value' => trim((string) ($data['lsp_website'] ?? '')) ?: null, 'type' => 'string', 'group' => self::GROUP_IDENTITY, 'description' => 'Situs web LSP.', 'is_public' => true],
                'app_footer_text' => ['value' => trim((string) $data['app_footer_text']), 'type' => 'string', 'group' => self::GROUP_IDENTITY, 'description' => 'Teks footer aplikasi.', 'is_public' => true],
                'default_timezone' => ['value' => trim((string) $data['default_timezone']), 'type' => 'string', 'group' => self::GROUP_LOCALE, 'description' => 'Zona waktu default aplikasi.', 'is_public' => true],
                'default_locale' => ['value' => trim((string) $data['default_locale']), 'type' => 'string', 'group' => self::GROUP_LOCALE, 'description' => 'Bahasa default aplikasi.', 'is_public' => true],
                'default_currency' => ['value' => strtoupper(trim((string) $data['default_currency'])), 'type' => 'string', 'group' => self::GROUP_LOCALE, 'description' => 'Mata uang default aplikasi.', 'is_public' => true],
            ];

            foreach ($attributes as $key => $setting) {
                SystemSetting::query()->updateOrCreate(
                    ['key' => $key],
                    [...$setting, 'updated_by' => $actor->getKey()],
                );
            }

            // Identitas LSP juga menjadi sumber default pengaturan sertifikat.
            $certificateSetting = CertificateSetting::query()->orderBy('id')->first();
            if ($certificateSetting) {
                $certificateSetting->forceFill([
                    'organization_name' => trim((string) $data['lsp_name']),
                    'organization_address' => trim((string) $data['lsp_address']),
                    'organization_contact' => trim((string) $data['lsp_contact']),
                    'organization_website' => trim((string) ($data['lsp_website'] ?? '')) ?: null,
                    'updated_by' => $actor->getKey(),
                ])->save();
            }

            $new = $this->identity();
            $this->audit->recordEvent(
                $actor,
                'application_settings.identity.updated',
                'application_settings',
                null,
                $this->auditSnapshot($old),
                $this->auditSnapshot($new),
                'Memperbarui identitas aplikasi dan LSP.',
                $request,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateNumbering(array $data, User $actor, Request $request): void
    {
        DB::transaction(function () use ($data, $actor, $request): void {
            $old = $this->numbering();
            $map = [
                'registration_number_prefix' => 'string',
                'registration_number_organization_code' => 'string',
                'registration_number_format' => 'string',
                'registration_number_sequence_length' => 'integer',
                'invoice_number_prefix' => 'string',
                'invoice_number_format' => 'string',
                'invoice_number_sequence_length' => 'integer',
                'payment_number_prefix' => 'string',
                'payment_number_format' => 'string',
                'payment_number_sequence_length' => 'integer',
                'assessment_admin_organization_code' => 'string',
                'assessment_admin_sequence_length' => 'integer',
                'assessment_admin_number_format' => 'string',
            ];

            foreach ($map as $key => $type) {
                $value = $data[$key] ?? $old[$key];
                if ($type === 'integer') {
                    $value = (int) $value;
                } else {
                    $value = trim((string) $value);
                }

                SystemSetting::query()->updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => (string) $value,
                        'type' => $type,
                        'group' => self::GROUP_NUMBERING,
                        'description' => 'Pengaturan penomoran dokumen: '.$key,
                        'is_public' => false,
                        'updated_by' => $actor->getKey(),
                    ],
                );
            }

            $this->audit->recordEvent(
                $actor,
                'application_settings.numbering.updated',
                'application_settings',
                null,
                $this->auditSnapshot($old),
                $this->auditSnapshot($this->numbering()),
                'Memperbarui pengaturan penomoran dokumen.',
                $request,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateAssessment(array $data, User $actor, Request $request): void
    {
        DB::transaction(function () use ($data, $actor, $request): void {
            $old = $this->assessment();
            $map = [
                'assessment_admin_internal_label' => ['internal_label', 'string'],
                'assessment_admin_draft_label' => ['draft_label', 'string'],
                'assessment_admin_license_number' => ['license_number', 'string'],
                'assessment_admin_footer_text' => ['footer_text', 'text'],
            ];

            foreach ($map as $key => [$field, $type]) {
                $value = trim((string) ($data[$field] ?? ''));
                SystemSetting::query()->updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => $value,
                        'type' => $type,
                        'group' => self::GROUP_ASSESSMENT,
                        'description' => 'Pengaturan template administrasi asesmen: '.$field,
                        'is_public' => false,
                        'updated_by' => $actor->getKey(),
                    ],
                );
            }

            $this->audit->recordEvent(
                $actor,
                'application_settings.assessment.updated',
                'application_settings',
                null,
                $old,
                $this->assessment(),
                'Memperbarui pengaturan template administrasi asesmen.',
                $request,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateNotification(array $data, User $actor, Request $request): void
    {
        DB::transaction(function () use ($data, $actor, $request): void {
            $old = $this->notification();
            $map = [
                'notification_email_enabled' => ['email_enabled', 'boolean'],
                'notification_database_enabled' => ['database_enabled', 'boolean'],
                'mail_mailer' => ['mailer', 'string'],
                'mail_host' => ['host', 'string'],
                'mail_port' => ['port', 'integer'],
                'mail_encryption' => ['encryption', 'string'],
                'mail_username' => ['username', 'string'],
                'mail_from_name' => ['mail_from_name', 'string'],
                'mail_from_address' => ['mail_from_address', 'string'],
                'notification_subject_prefix' => ['subject_prefix', 'string'],
                'notification_email_footer' => ['email_footer', 'text'],
                'applicant_registration_verification_hours' => ['registration_verification_hours', 'integer'],
                'applicant_registration_email_subject' => ['registration_email_subject', 'string'],
                'applicant_registration_email_intro' => ['registration_email_intro', 'text'],
                'assessor_registration_email_subject' => ['assessor_registration_email_subject', 'string'],
                'assessor_registration_email_intro' => ['assessor_registration_email_intro', 'text'],
            ];

            foreach ($map as $key => [$field, $type]) {
                $raw = $data[$field] ?? '';
                $value = match ($type) {
                    'boolean' => filter_var($raw, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
                    'integer' => (string) (int) $raw,
                    default => trim((string) $raw),
                };

                SystemSetting::query()->updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => $value,
                        'type' => $type,
                        'group' => self::GROUP_NOTIFICATION,
                        'description' => 'Pengaturan notifikasi dan email: '.$field,
                        'is_public' => false,
                        'updated_by' => $actor->getKey(),
                    ],
                );
            }

            $password = trim((string) ($data['mail_password'] ?? ''));
            $clearPassword = filter_var($data['clear_mail_password'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($password !== '' || $clearPassword) {
                SystemSetting::query()->updateOrCreate(
                    ['key' => 'mail_password'],
                    [
                        'value' => $password !== '' ? Crypt::encryptString($password) : null,
                        'type' => 'encrypted',
                        'group' => self::GROUP_NOTIFICATION,
                        'description' => 'Kata sandi SMTP (terenkripsi).',
                        'is_public' => false,
                        'updated_by' => $actor->getKey(),
                    ],
                );
            }

            $this->audit->recordEvent(
                $actor,
                'application_settings.notification.updated',
                'application_settings',
                null,
                $old,
                $this->notification(),
                'Memperbarui pengaturan notifikasi dan email.',
                $request,
            );
        });
    }

    public function storeLogo(UploadedFile $file, User $actor, Request $request): string
    {
        $disk = Storage::disk(self::LOGO_DISK);
        $extension = strtolower($file->getClientOriginalExtension() ?: 'png');
        $path = $file->storeAs(
            self::LOGO_DIRECTORY,
            'logo-'.now()->format('YmdHis').'-'.substr(hash('sha256', $file->getClientOriginalName().microtime(true)), 0, 8).'.'.$extension,
            self::LOGO_DISK,
        );

        $old = $this->identity()['lsp_logo_path'];
        DB::transaction(function () use ($path, $old, $actor, $request, $disk): void {
            SystemSetting::query()->updateOrCreate(
                ['key' => 'lsp_logo_path'],
                [
                    'value' => $path,
                    'type' => 'string',
                    'group' => self::GROUP_IDENTITY,
                    'description' => 'Path logo aplikasi pada disk privat.',
                    'is_public' => true,
                    'updated_by' => $actor->getKey(),
                ],
            );

            if (is_string($old) && $old !== '' && $old !== $path && $disk->exists($old)) {
                $disk->delete($old);
            }

            $this->audit->recordEvent(
                $actor,
                'application_settings.logo.uploaded',
                'application_settings',
                null,
                ['lsp_logo_path' => $old],
                ['lsp_logo_path' => $path],
                'Mengunggah logo aplikasi.',
                $request,
            );
        });

        return $path;
    }

    public function deleteLogo(User $actor, Request $request): void
    {
        $disk = Storage::disk(self::LOGO_DISK);
        $old = $this->identity()['lsp_logo_path'];

        DB::transaction(function () use ($old, $actor, $request, $disk): void {
            SystemSetting::query()->updateOrCreate(
                ['key' => 'lsp_logo_path'],
                [
                    'value' => null,
                    'type' => 'string',
                    'group' => self::GROUP_IDENTITY,
                    'description' => 'Path logo aplikasi pada disk privat.',
                    'is_public' => true,
                    'updated_by' => $actor->getKey(),
                ],
            );

            if (is_string($old) && $old !== '' && $disk->exists($old)) {
                $disk->delete($old);
            }

            $this->audit->recordEvent(
                $actor,
                'application_settings.logo.deleted',
                'application_settings',
                null,
                ['lsp_logo_path' => $old],
                ['lsp_logo_path' => null],
                'Menghapus logo aplikasi.',
                $request,
            );
        });
    }

    public function logoPath(): ?string
    {
        $path = $this->identity()['lsp_logo_path'];

        return is_string($path) && $path !== '' ? $path : null;
    }

    public function logoDataUri(): ?string
    {
        $path = $this->logoPath();

        if ($path === null) {
            return null;
        }

        try {
            $disk = Storage::disk(self::LOGO_DISK);
            if (! $disk->exists($path)) {
                return null;
            }
            $mime = $disk->mimeType($path) ?: 'image/png';

            return 'data:'.$mime.';base64,'.base64_encode((string) $disk->get($path));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    private function auditSnapshot(array $snapshot): array
    {
        return $snapshot;
    }
}
