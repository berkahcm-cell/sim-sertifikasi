<?php

namespace Tests\Feature\ApplicationSettings;

use App\Enums\UserRole;
use App\Models\SystemSetting;
use App\Models\User;
use App\Modules\Applicants\Mail\ApplicantRegistrationVerificationMail;
use App\Modules\Applicants\Models\ApplicantRegistrationRequest;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use App\Modules\Certificates\Services\CertificateSettingService;
use App\Modules\Certification\Models\CertificateSetting;
use App\Modules\CertificationAdministration\Services\DocumentNumberGenerator;
use App\Modules\CertificationAdministration\Services\PrintDocumentService;
use App\Modules\CertificationAdministration\Support\DocumentType;
use App\Modules\Notifications\Notifications\PlatformDatabaseChannel;
use App\Modules\Notifications\Notifications\PlatformNotification;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Payments\Models\PaymentSetting;
use App\Modules\Payments\Services\InvoiceNumberGenerator;
use App\Modules\Payments\Services\PaymentNumberGenerator;
use App\Modules\Registration\Services\RegistrationNumberGenerator;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Mail\AssessorRegistrationVerificationMail;
use App\Modules\UserManagement\Models\AssessorRegistrationRequest;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicationSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        $this->superadmin = User::factory()->withRole(UserRole::Superadmin)->create();
    }

    public function test_superadmin_can_open_all_application_settings_pages_and_sidebar_link_is_active(): void
    {
        $dashboard = $this->actingAs($this->superadmin)->get(route('dashboard'));
        $dashboard->assertOk()
            ->assertSee(route('admin.application-settings.dashboard'))
            ->assertSee('Pengaturan Aplikasi');

        foreach ([
            'admin.application-settings.dashboard',
            'admin.application-settings.identity.edit',
            'admin.application-settings.numbering.edit',
            'admin.application-settings.assessment.edit',
            'admin.application-settings.certificate.edit',
            'admin.application-settings.notification.edit',
            'admin.application-settings.payment.edit',
        ] as $routeName) {
            $this->actingAs($this->superadmin)->get(route($routeName))
                ->assertOk();
        }
    }

    public function test_non_superadmin_roles_cannot_access_or_update_application_settings(): void
    {
        foreach ([UserRole::AdminLsp, UserRole::Direktur, UserRole::AdminMitra, UserRole::AdminTuk, UserRole::Asesor, UserRole::Asesi] as $role) {
            $user = User::factory()->withRole($role)->create([
                'mitra_id' => $role === UserRole::AdminMitra ? Mitra::factory()->create()->id : null,
                'tuk_id' => $role === UserRole::AdminTuk ? Tuk::factory()->create()->id : null,
            ]);

            $this->actingAs($user)->get(route('admin.application-settings.dashboard'))->assertForbidden();
            $this->actingAs($user)->put(route('admin.application-settings.identity.update'), [])->assertForbidden();
        }

        auth()->logout();
        $this->get(route('admin.application-settings.dashboard'))->assertRedirect(route('login'));
    }

    public function test_identity_update_persists_syncs_certificate_and_audits_changes(): void
    {
        CertificateSetting::create([
            'organization_name' => 'Lama',
            'organization_address' => 'Alamat lama',
            'organization_contact' => 'Kontak lama',
            'organization_website' => 'https://lama.test',
            'organization_code' => 'LAMA',
            'default_validity_years' => 3,
            'number_format' => 'LAMA/{scheme}/{year}/{sequence}',
            'number_sequence_length' => 6,
            'number_reset_policy' => 'yearly',
        ]);

        $payload = [
            'app_name' => 'SIM-SERTI Baru',
            'lsp_name' => 'LSP Komsindo Nusantara',
            'lsp_code' => 'KOMNEW',
            'lsp_address' => 'Jl. Baru No. 10, Jakarta',
            'lsp_contact' => '021-1234567',
            'lsp_email' => 'halo@lsp.test',
            'lsp_website' => 'https://lsp.test',
            'app_footer_text' => 'Footer aplikasi baru',
            'default_timezone' => 'Asia/Jakarta',
            'default_locale' => 'id',
            'default_currency' => 'IDR',
        ];

        $this->actingAs($this->superadmin)
            ->put(route('admin.application-settings.identity.update'), $payload)
            ->assertRedirect(route('admin.application-settings.identity.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('system_settings', ['key' => 'app_name', 'value' => 'SIM-SERTI Baru']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'application_settings.identity.updated']);

        $certificate = app(CertificateSettingService::class)->current();
        $this->assertSame('LSP Komsindo Nusantara', $certificate->organization_name);
        $this->assertSame('Jl. Baru No. 10, Jakarta', $certificate->organization_address);
        $this->assertSame('021-1234567', $certificate->organization_contact);

        // Identitas terintegrasi dengan layout aplikasi dan halaman tamu.
        $this->actingAs($this->superadmin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('SIM-SERTI Baru')
            ->assertSee('LSP Komsindo Nusantara')
            ->assertSee('Footer aplikasi baru');

        auth()->logout();
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('SIM-SERTI Baru')
            ->assertSee('Footer aplikasi baru');
    }

    public function test_logo_upload_is_served_and_can_be_deleted(): void
    {
        Storage::fake('local');

        $upload = UploadedFile::fake()->image('logo.png', 120, 120);

        $this->actingAs($this->superadmin)
            ->post(route('admin.application-settings.identity.logo.upload'), ['logo' => $upload])
            ->assertRedirect(route('admin.application-settings.identity.edit'))
            ->assertSessionHas('success');

        $path = app(ApplicationSettingsService::class)->logoPath();
        $this->assertNotNull($path);
        Storage::disk('local')->assertExists($path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'application_settings.logo.uploaded']);

        $this->get(route('app.logo'))->assertOk()->assertHeader('Content-Type', 'image/png');

        $logoUrl = app(ApplicationSettingsService::class)->identity()['logo_url'];
        $this->assertNotNull($logoUrl);
        $this->actingAs($this->superadmin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee($logoUrl, false);
        auth()->logout();
        $this->get(route('login'))
            ->assertOk()
            ->assertSee($logoUrl, false);
        $this->get(route('home'))
            ->assertOk()
            ->assertSee($logoUrl, false);

        $this->actingAs($this->superadmin)
            ->delete(route('admin.application-settings.identity.logo.delete'))
            ->assertRedirect(route('admin.application-settings.identity.edit'));

        $this->assertNull(app(ApplicationSettingsService::class)->logoPath());
        Storage::disk('local')->assertMissing($path);
        $this->get(route('app.logo'))->assertNotFound();

        $this->actingAs($this->superadmin)
            ->post(route('admin.application-settings.identity.logo.upload'), ['logo' => UploadedFile::fake()->create('evil.svg', 10, 'image/svg+xml')])
            ->assertSessionHasErrors('logo');
    }

    public function test_numbering_settings_drive_registration_invoice_payment_and_assessment_generators(): void
    {
        $payload = [
            'registration_number_prefix' => 'REGX',
            'registration_number_organization_code' => 'ORGX',
            'registration_number_format' => 'REGX/{org}/{year}/{sequence}',
            'registration_number_sequence_length' => 4,
            'invoice_number_prefix' => 'INVX',
            'invoice_number_format' => '{prefix}/{year}/{sequence}',
            'invoice_number_sequence_length' => 5,
            'payment_number_prefix' => 'PAYX',
            'payment_number_format' => '{prefix}/{year}/{sequence}',
            'payment_number_sequence_length' => 5,
            'assessment_admin_organization_code' => 'ADM',
            'assessment_admin_sequence_length' => 4,
            'assessment_admin_number_format' => '{prefix}/{org}/{year}/{sequence}',
        ];

        $this->actingAs($this->superadmin)
            ->put(route('admin.application-settings.numbering.update'), $payload)
            ->assertRedirect(route('admin.application-settings.numbering.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('audit_logs', ['action' => 'application_settings.numbering.updated']);
        $this->assertDatabaseHas('system_settings', ['key' => 'invoice_number_prefix', 'value' => 'INVX']);

        $year = now('Asia/Jakarta')->format('Y');
        $registrationNumber = app(RegistrationNumberGenerator::class)->generate();
        $this->assertStringStartsWith("REGX/ORGX/{$year}/", $registrationNumber);
        $this->assertSame(4, strlen(substr($registrationNumber, strrpos($registrationNumber, '/') + 1)));

        $invoiceNumber = app(InvoiceNumberGenerator::class)->generate();
        $this->assertStringStartsWith("INVX/{$year}/", $invoiceNumber);

        $paymentNumber = app(PaymentNumberGenerator::class)->generate();
        $this->assertStringStartsWith("PAYX/{$year}/", $paymentNumber);

        $documentNumber = app(DocumentNumberGenerator::class)->generate(DocumentType::Minutes, $this->superadmin);
        $this->assertStringStartsWith("BA/ADM/{$year}/", $documentNumber);
        $this->assertSame(4, strlen(substr($documentNumber, strrpos($documentNumber, '/') + 1)));
    }

    public function test_numbering_validation_rejects_invalid_formats(): void
    {
        $payload = [
            'registration_number_prefix' => 'REG',
            'registration_number_organization_code' => 'KOM',
            'registration_number_format' => 'REG/{org}/{year}',
            'registration_number_sequence_length' => 6,
            'invoice_number_prefix' => 'INV',
            'invoice_number_format' => '{prefix}/{year}/{sequence}/{unknown}',
            'invoice_number_sequence_length' => 6,
            'payment_number_prefix' => 'PAY',
            'payment_number_format' => '{prefix}/{year}/{sequence}',
            'payment_number_sequence_length' => 6,
            'assessment_admin_organization_code' => 'KOM',
            'assessment_admin_sequence_length' => 5,
            'assessment_admin_number_format' => '{prefix}/{org}/{year}/{sequence}',
        ];

        $this->actingAs($this->superadmin)
            ->from(route('admin.application-settings.numbering.edit'))
            ->put(route('admin.application-settings.numbering.update'), $payload)
            ->assertSessionHasErrors(['registration_number_format', 'invoice_number_format']);
    }

    public function test_assessment_template_settings_are_used_by_print_document_and_audited(): void
    {
        $this->actingAs($this->superadmin)
            ->put(route('admin.application-settings.identity.update'), [
                'app_name' => 'SIM-SERTI KOMSINDO',
                'lsp_name' => 'LSP Komsindo Dokumen',
                'lsp_code' => 'KOMDOC',
                'lsp_address' => 'Alamat Dokumen',
                'lsp_contact' => 'Kontak Dokumen',
                'lsp_email' => 'doc@lsp.test',
                'lsp_website' => '',
                'app_footer_text' => 'Footer',
                'default_timezone' => 'Asia/Jakarta',
                'default_locale' => 'id',
                'default_currency' => 'IDR',
            ])->assertRedirect();

        $this->actingAs($this->superadmin)
            ->put(route('admin.application-settings.assessment.update'), [
                'internal_label' => 'DOKUMEN INTERNAL UJI',
                'draft_label' => 'DRAF UJI',
                'license_number' => 'LIS-123',
                'footer_text' => 'Footer dokumen uji',
            ])
            ->assertRedirect(route('admin.application-settings.assessment.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('audit_logs', ['action' => 'application_settings.assessment.updated']);

        $html = app(PrintDocumentService::class)->view([
            'title' => 'Dokumen Uji',
            'blocks' => [],
            'preview' => true,
        ])->render();

        $this->assertStringContainsString('DOKUMEN INTERNAL UJI', $html);
        $this->assertStringContainsString('DRAF UJI', $html);
        $this->assertStringContainsString('LSP Komsindo Dokumen', $html);
        $this->assertStringContainsString('Alamat Dokumen', $html);
        $this->assertStringContainsString('LIS-123', $html);
        $this->assertStringContainsString('Footer dokumen uji', $html);
    }

    public function test_certificate_settings_and_numbering_can_be_managed_centrally(): void
    {
        $this->actingAs($this->superadmin)
            ->put(route('admin.application-settings.certificate.update'), [
                'organization_name' => 'LSP Sertifikat Uji',
                'organization_address' => 'Alamat Sertifikat',
                'organization_contact' => 'Kontak Sertifikat',
                'organization_website' => 'https://sertifikat.test',
                'default_validity_years' => 5,
                'verification_notice' => 'Pemberitahuan verifikasi uji',
                'default_template_id' => null,
            ])
            ->assertRedirect(route('admin.application-settings.certificate.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('certificate_settings', [
            'organization_name' => 'LSP Sertifikat Uji',
            'default_validity_years' => 5,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate.settings.updated']);

        $this->actingAs($this->superadmin)
            ->put(route('admin.application-settings.certificate.numbering.update'), [
                'organization_code' => 'CERTX',
                'number_format' => 'CERTX/{scheme}/{year}/{sequence}',
                'number_sequence_length' => 8,
                'number_reset_policy' => 'monthly',
            ])
            ->assertRedirect(route('admin.application-settings.certificate.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('certificate_settings', [
            'organization_code' => 'CERTX',
            'number_format' => 'CERTX/{scheme}/{year}/{sequence}',
            'number_sequence_length' => 8,
            'number_reset_policy' => 'monthly',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate.numbering.updated']);
    }

    public function test_notification_and_email_settings_control_notification_channels_and_content(): void
    {
        $payload = [
            'email_enabled' => '0',
            'database_enabled' => '1',
            'mail_from_name' => 'LSP Pengirim',
            'mail_from_address' => 'pengirim@lsp.test',
            'subject_prefix' => '[LSP-UJI]',
            'email_footer' => 'Footer email uji',
        ];

        $this->actingAs($this->superadmin)
            ->put(route('admin.application-settings.notification.update'), $payload)
            ->assertRedirect(route('admin.application-settings.notification.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('audit_logs', ['action' => 'application_settings.notification.updated']);
        $this->assertDatabaseHas('system_settings', ['key' => 'notification_email_enabled', 'value' => '0']);

        $recipient = User::factory()->create(['email' => 'penerima@lsp.test']);
        $notification = new PlatformNotification('invoice.issued', 'Judul Uji', 'Pesan uji', 'payment');
        $this->assertSame([PlatformDatabaseChannel::class], $notification->via($recipient));

        // Saat email aktif, subjek dan footer memakai pengaturan aplikasi.
        $this->actingAs($this->superadmin)
            ->put(route('admin.application-settings.notification.update'), [
                ...$payload,
                'email_enabled' => '1',
            ])->assertRedirect();

        $this->assertContains(MailChannel::class, $notification->via($recipient));
        $mail = $notification->toMail($recipient);
        $this->assertSame('[LSP-UJI] Judul Uji', $mail->subject);
        $this->assertContains('Footer email uji', $mail->introLines);

        // Middleware menerapkan config runtime pada request web.
        $this->actingAs($this->superadmin)->get(route('admin.application-settings.notification.edit'))->assertOk();
        $this->assertSame('pengirim@lsp.test', config('mail.from.address'));
        $this->assertSame('LSP Pengirim', config('mail.from.name'));
    }

    public function test_email_settings_and_registration_verification_email_are_configurable(): void
    {
        $payload = [
            'email_enabled' => '1',
            'database_enabled' => '1',
            'mailer' => 'smtp',
            'host' => 'smtp.lsp-uji.test',
            'port' => '587',
            'encryption' => 'tls',
            'username' => 'smtp-user',
            'mail_password' => 'smtp-secret-uji',
            'mail_from_name' => 'LSP Verifikasi',
            'mail_from_address' => 'verifikasi@lsp.test',
            'subject_prefix' => '[LSP-VERIF]',
            'email_footer' => 'Footer verifikasi uji',
            'registration_verification_hours' => '12',
            'registration_email_subject' => 'Aktivasi Akun Uji',
            'registration_email_intro' => 'Silakan verifikasi alamat email Anda untuk mengaktifkan akun.',
        ];

        $this->actingAs($this->superadmin)
            ->put(route('admin.application-settings.notification.update'), $payload)
            ->assertRedirect(route('admin.application-settings.notification.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('audit_logs', ['action' => 'application_settings.notification.updated']);
        $this->assertDatabaseHas('system_settings', ['key' => 'mail_mailer', 'value' => 'smtp']);
        $this->assertDatabaseHas('system_settings', ['key' => 'mail_host', 'value' => 'smtp.lsp-uji.test']);
        $this->assertDatabaseHas('system_settings', ['key' => 'applicant_registration_verification_hours', 'value' => '12']);

        $storedPassword = (string) SystemSetting::query()->where('key', 'mail_password')->value('value');
        $this->assertNotSame('', $storedPassword);
        $this->assertStringNotContainsString('smtp-secret-uji', $storedPassword);

        // Password tidak pernah dikembalikan ke tampilan.
        $this->actingAs($this->superadmin)
            ->get(route('admin.application-settings.notification.edit'))
            ->assertOk()
            ->assertSee('Sudah diatur')
            ->assertDontSee('smtp-secret-uji');

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.lsp-uji.test', config('mail.mailers.smtp.host'));
        $this->assertSame(587, (int) config('mail.mailers.smtp.port'));
        $this->assertSame('tls', config('mail.mailers.smtp.encryption'));
        $this->assertSame('smtp-user', config('mail.mailers.smtp.username'));
        $this->assertSame('smtp-secret-uji', config('mail.mailers.smtp.password'));

        $notification = app(ApplicationSettingsService::class)->notification();
        $this->assertTrue($notification['password_configured']);
        $this->assertSame(12, $notification['registration_verification_hours']);
        $this->assertSame('Aktivasi Akun Uji', $notification['registration_email_subject']);

        // Pendaftaran publik memakai pengaturan email verifikasi terbaru.
        auth()->logout();
        Mail::fake();

        $this->post(route('register.asesi.store'), [
            'name' => 'Asesi Email Uji',
            'nik' => '3201010101012999',
            'birth_place' => 'Bandung',
            'birth_date' => '1995-05-05',
            'gender' => 'P',
            'email' => 'asesi.email.uji@example.test',
            'phone' => '081234567899',
            'address' => 'Jl. Email Uji No. 1',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'terms' => '1',
        ])->assertRedirect();

        $registration = ApplicantRegistrationRequest::query()->where('email', 'asesi.email.uji@example.test')->firstOrFail();
        $this->assertTrue($registration->expires_at->between(now()->addHours(11), now()->addHours(13)));

        Mail::assertSent(ApplicantRegistrationVerificationMail::class, function (ApplicantRegistrationVerificationMail $mail) use ($registration): bool {
            $html = $mail->render();

            return $mail->hasTo($registration->email)
                && $mail->mailSubject === '[LSP-VERIF] Aktivasi Akun Uji'
                && str_contains($html, 'Silakan verifikasi alamat email Anda')
                && str_contains($html, 'Footer verifikasi uji')
                && str_contains($html, '/register/asesi/verifikasi/'.$registration->uuid);
        });
    }

    public function test_assessor_registration_email_settings_are_configurable_and_used(): void
    {
        $payload = [
            'email_enabled' => '1',
            'database_enabled' => '1',
            'mail_from_name' => 'LSP Verifikasi Asesor',
            'mail_from_address' => 'verifikasi-asesor@lsp.test',
            'subject_prefix' => '[LSP-ASR]',
            'email_footer' => 'Footer verifikasi asesor uji',
            'registration_verification_hours' => '10',
            'assessor_registration_email_subject' => 'Aktivasi Akun Asesor Uji',
            'assessor_registration_email_intro' => 'Silakan verifikasi email Anda untuk mengaktifkan akun Asesor.',
        ];

        $this->actingAs($this->superadmin)
            ->put(route('admin.application-settings.notification.update'), $payload)
            ->assertRedirect(route('admin.application-settings.notification.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('system_settings', ['key' => 'assessor_registration_email_subject', 'value' => 'Aktivasi Akun Asesor Uji']);
        $this->assertDatabaseHas('system_settings', ['key' => 'assessor_registration_email_intro', 'value' => 'Silakan verifikasi email Anda untuk mengaktifkan akun Asesor.']);

        $notification = app(ApplicationSettingsService::class)->notification();
        $this->assertSame('Aktivasi Akun Asesor Uji', $notification['assessor_registration_email_subject']);
        $this->assertSame(10, $notification['registration_verification_hours']);

        auth()->logout();
        Mail::fake();

        $this->post(route('register.asesor.store'), [
            'name' => 'Asesor Email Uji',
            'national_id' => '3201010101012888',
            'email' => 'asesor.email.uji@example.test',
            'phone' => '081234567888',
            'address' => 'Jl. Email Asesor No. 1',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'terms' => '1',
        ])->assertRedirect();

        $registration = AssessorRegistrationRequest::query()->where('email', 'asesor.email.uji@example.test')->firstOrFail();
        $this->assertTrue($registration->expires_at->between(now()->addHours(9), now()->addHours(11)));

        Mail::assertSent(AssessorRegistrationVerificationMail::class, function (AssessorRegistrationVerificationMail $mail) use ($registration): bool {
            $html = $mail->render();

            return $mail->hasTo($registration->email)
                && $mail->mailSubject === '[LSP-ASR] Aktivasi Akun Asesor Uji'
                && str_contains($html, 'Silakan verifikasi email Anda untuk mengaktifkan akun Asesor')
                && str_contains($html, 'Footer verifikasi asesor uji')
                && str_contains($html, '/register/asesor/verifikasi/'.$registration->uuid);
        });
    }

    public function test_payment_settings_are_delegated_to_payment_setting_service(): void
    {
        $this->actingAs($this->superadmin)
            ->put(route('admin.application-settings.payment.update'), [
                'bank_name' => 'Bank Uji',
                'bank_account_name' => 'LSP Komsindo',
                'bank_account_number' => '1234567890',
                'payment_instructions' => 'Instruksi uji',
                'due_days' => 10,
                'allow_cash' => '0',
                'allow_partial' => '1',
                'partial_minimum' => 50000,
            ])
            ->assertRedirect(route('admin.application-settings.payment.edit'))
            ->assertSessionHas('success');

        $setting = PaymentSetting::query()->orderBy('id')->firstOrFail();
        $this->assertSame('Bank Uji', $setting->bank_name);
        $this->assertSame(10, $setting->due_days);
        $this->assertFalse($setting->allow_cash);
        $this->assertTrue($setting->allow_partial);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment_setting.updated']);
    }
}
