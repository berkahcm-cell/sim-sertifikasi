<?php

namespace Tests\Feature\Notifications;

use App\Enums\AssessmentResultStatus;
use App\Enums\AssessorAssignmentRole;
use App\Enums\AssessorAssignmentStatus;
use App\Enums\CertificateStatus;
use App\Enums\InvoiceStatus;
use App\Enums\NotificationStatus;
use App\Enums\ScheduleApplicantStatus;
use App\Enums\ScheduleStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\Notification\Models\Notification as PlatformNotificationRecord;
use App\Modules\Notification\Models\NotificationPreference;
use App\Modules\Notifications\Notifications\PlatformDatabaseChannel;
use App\Modules\Notifications\Notifications\PlatformNotification;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use Carbon\CarbonInterface;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_notification_is_deduplicated_by_type_and_event_key(): void
    {
        $user = User::factory()->withRole(UserRole::Asesi)->create();
        $notifications = app(NotificationService::class);

        $notifications->notify($user, 'general.test', 'Judul', 'Pesan uji', [], null, 'general', null, 'event-key-1');
        $notifications->notify($user, 'general.test', 'Judul', 'Pesan uji', [], null, 'general', null, 'event-key-1');

        $this->assertSame(1, PlatformNotificationRecord::query()
            ->where('user_id', $user->id)
            ->where('type', 'general.test')
            ->where('event_key', 'event-key-1')
            ->count());

        $notifications->notify($user, 'general.test', 'Judul Kedua', 'Pesan kedua', [], null, 'general', null, 'event-key-2');

        $this->assertSame(2, PlatformNotificationRecord::query()
            ->where('user_id', $user->id)
            ->where('type', 'general.test')
            ->count());
    }

    public function test_database_channel_respects_user_preferences(): void
    {
        $user = User::factory()->withRole(UserRole::Asesi)->create();
        $service = app(NotificationService::class);

        $service->notify($user, 'assessment.test', 'Jadwal', 'Pesan asesmen', [], null, 'assessment', null, 'pref-a1');

        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => 'assessment.test',
            'event_key' => 'pref-a1',
            'category' => 'assessment',
        ]);

        NotificationPreference::query()->create([
            'user_id' => $user->id,
            'email_enabled' => true,
            'database_enabled' => true,
            'payment_notifications' => false,
            'certificate_notifications' => true,
            'assessment_notifications' => true,
        ]);

        $service->notify($user, 'payment.test', 'Pembayaran', 'Pesan pembayaran', [], null, 'payment', null, 'pref-p1');

        $this->assertDatabaseMissing('notifications', [
            'user_id' => $user->id,
            'type' => 'payment.test',
        ]);

        $service->notify($user, 'assessment.test', 'Jadwal Dua', 'Pesan asesmen dua', [], null, 'assessment', null, 'pref-a2');
        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => 'assessment.test',
            'event_key' => 'pref-a2',
        ]);

        NotificationPreference::query()->where('user_id', $user->id)->update(['database_enabled' => false]);

        $service->notify($user, 'assessment.test', 'Jadwal Tiga', 'Pesan asesmen tiga', [], null, 'assessment', null, 'pref-a3');

        $this->assertDatabaseMissing('notifications', [
            'user_id' => $user->id,
            'event_key' => 'pref-a3',
        ]);
    }

    public function test_email_channel_selection_and_mail_content_follow_preferences_and_config(): void
    {
        NotificationFacade::fake();

        $user = User::factory()->withRole(UserRole::Asesi)->create(['email' => 'asesi@example.test']);
        $service = app(NotificationService::class);

        $service->notify($user, 'payment.test', 'Pembayaran Masuk', 'Pesan pembayaran', [], 'https://example.test/invoice', 'payment', null, 'mail-1');
        NotificationFacade::assertSentTo($user, PlatformNotification::class, function (PlatformNotification $notification, array $channels): bool {
            return $notification->eventKey === 'mail-1'
                && in_array(PlatformDatabaseChannel::class, $channels, true)
                && in_array(MailChannel::class, $channels, true);
        });

        NotificationPreference::query()->create([
            'user_id' => $user->id,
            'email_enabled' => false,
            'database_enabled' => true,
            'payment_notifications' => true,
            'certificate_notifications' => true,
            'assessment_notifications' => true,
        ]);

        $service->notify($user, 'payment.test', 'Pembayaran Dua', 'Pesan pembayaran dua', [], null, 'payment', null, 'mail-2');
        NotificationFacade::assertSentTo($user, PlatformNotification::class, function (PlatformNotification $notification, array $channels): bool {
            return $notification->eventKey === 'mail-2'
                && $channels === [PlatformDatabaseChannel::class];
        });

        NotificationPreference::query()->where('user_id', $user->id)->update([
            'email_enabled' => true,
            'database_enabled' => false,
        ]);

        $service->notify($user, 'payment.test', 'Pembayaran Tiga', 'Pesan pembayaran tiga', [], null, 'payment', null, 'mail-3');
        NotificationFacade::assertSentTo($user, PlatformNotification::class, function (PlatformNotification $notification, array $channels): bool {
            return $notification->eventKey === 'mail-3'
                && $channels === [MailChannel::class];
        });

        NotificationPreference::query()->where('user_id', $user->id)->update([
            'email_enabled' => true,
            'database_enabled' => true,
        ]);
        config(['sim_serti.notification_email_enabled' => false]);

        $service->notify($user, 'payment.test', 'Pembayaran Empat', 'Pesan pembayaran empat', [], null, 'payment', null, 'mail-4');
        NotificationFacade::assertSentTo($user, PlatformNotification::class, function (PlatformNotification $notification, array $channels): bool {
            return $notification->eventKey === 'mail-4'
                && $channels === [PlatformDatabaseChannel::class];
        });

        $mail = (new PlatformNotification(
            'payment.test',
            'Pembayaran Masuk',
            'Pesan pembayaran',
            'payment',
            [],
            'https://example.test/invoice',
            'mail-manual',
        ))->toMail($user);

        $this->assertSame('[SIM-SERTI KOMSINDO] Pembayaran Masuk', $mail->subject);
        $this->assertSame('https://example.test/invoice', $mail->actionUrl);
        $this->assertContains('Pesan pembayaran', $mail->introLines);
        $this->assertContains('Kategori: Pembayaran.', $mail->introLines);
    }

    public function test_notification_center_is_scoped_to_owner_and_mark_read(): void
    {
        $owner = User::factory()->withRole(UserRole::Asesi)->create();
        $other = User::factory()->withRole(UserRole::Asesi)->create();
        $service = app(NotificationService::class);

        $service->notify($owner, 'general.test', 'Judul Milik Saya', 'Pesan satu', [], null, 'general', null, 'center-1');
        $service->notify($owner, 'general.test', 'Judul Milik Saya Dua', 'Pesan dua', [], null, 'general', null, 'center-2');
        $service->notify($other, 'general.test', 'Judul Milik Orang Lain', 'Pesan tiga', [], null, 'general', null, 'center-3');

        $own = PlatformNotificationRecord::query()->where('event_key', 'center-1')->firstOrFail();
        $ownSecond = PlatformNotificationRecord::query()->where('event_key', 'center-2')->firstOrFail();
        $otherNotification = PlatformNotificationRecord::query()->where('event_key', 'center-3')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Judul Milik Saya')
            ->assertDontSee('Judul Milik Orang Lain');

        $this->actingAs($owner)
            ->post(route('notifications.read', $otherNotification))
            ->assertNotFound();

        $this->assertNull($otherNotification->refresh()->read_at);

        $this->actingAs($owner)
            ->post(route('notifications.read', $own))
            ->assertRedirect(route('notifications.index'));

        $own->refresh();
        $this->assertNotNull($own->read_at);
        $this->assertSame(NotificationStatus::Read, $own->status);

        $this->actingAs($owner)
            ->post(route('notifications.read-all'))
            ->assertStatus(302);

        $this->assertNotNull($ownSecond->refresh()->read_at);
        $this->assertNull($otherNotification->refresh()->read_at);
    }

    public function test_notification_preferences_endpoint_updates_values_and_enforces_permission(): void
    {
        $user = User::factory()->withRole(UserRole::Asesi)->create();

        $this->actingAs($user)
            ->get(route('notifications.preferences.edit'))
            ->assertOk();

        $this->actingAs($user)
            ->put(route('notifications.preferences.update'), [
                'email_enabled' => '0',
                'database_enabled' => '1',
                'payment_notifications' => '0',
                'certificate_notifications' => '1',
                'assessment_notifications' => '0',
            ])
            ->assertRedirect();

        $preference = NotificationPreference::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertFalse($preference->email_enabled);
        $this->assertTrue($preference->database_enabled);
        $this->assertFalse($preference->payment_notifications);
        $this->assertTrue($preference->certificate_notifications);
        $this->assertFalse($preference->assessment_notifications);

        $roleless = User::factory()->create();

        $this->actingAs($roleless)
            ->get(route('notifications.preferences.edit'))
            ->assertForbidden();

        $this->actingAs($roleless)
            ->put(route('notifications.preferences.update'), ['email_enabled' => '1'])
            ->assertForbidden();

        auth()->logout();
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }

    public function test_invoice_notifications_and_due_soon_command_with_overdue_marking(): void
    {
        $ctx = $this->invoiceContext();
        $service = app(NotificationService::class);

        $issued = $this->issuedInvoice($ctx, now()->addDays(2));
        $service->invoiceIssued($issued);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $ctx['asesi']->id,
            'type' => 'invoice.issued',
            'category' => 'payment',
        ]);

        $service->invoicePaid($issued);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $ctx['asesi']->id,
            'type' => 'invoice.paid',
            'category' => 'payment',
        ]);

        $this->artisan('app:send-invoice-due-soon', ['--days' => 3])->assertSuccessful();
        $this->artisan('app:send-invoice-due-soon', ['--days' => 3])->assertSuccessful();

        $this->assertSame(1, PlatformNotificationRecord::query()
            ->where('user_id', $ctx['asesi']->id)
            ->where('type', 'invoice.due_soon')
            ->count());

        $overdue = $this->issuedInvoice($ctx, now()->subDay());

        $this->artisan('app:send-invoice-due-soon', ['--days' => 3])->assertSuccessful();

        $this->assertSame(InvoiceStatus::Overdue, $overdue->refresh()->invoice_status);
        $this->assertSame(1, PlatformNotificationRecord::query()
            ->where('user_id', $ctx['asesi']->id)
            ->where('type', 'invoice.due_soon')
            ->count());
    }

    public function test_schedule_and_assignment_notification_events_are_delivered_and_deduplicated(): void
    {
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        $mitra = Mitra::factory()->create();
        $tuk = Tuk::factory()->create(['mitra_id' => $mitra->id]);
        $scheme = Scheme::factory()->create();
        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $applicant = Applicant::factory()->create(['user_id' => $asesi->id]);
        $registration = Registration::factory()->verified()->create([
            'applicant_id' => $applicant->id,
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ]);

        $schedule = AssessmentSchedule::create([
            'schedule_number' => 'JAD-NOTIF-'.fake()->unique()->numerify('######'),
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'title' => 'Jadwal Uji Notifikasi',
            'assessment_date' => now()->addDays(7)->toDateString(),
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'participant_capacity' => 5,
            'participant_count' => 1,
            'status' => ScheduleStatus::Confirmed,
            'scheme_name_snapshot' => $scheme->name,
            'tuk_name_snapshot' => $tuk->name,
            'created_by' => $admin->id,
        ]);

        ScheduleApplicant::create([
            'assessment_schedule_id' => $schedule->id,
            'registration_id' => $registration->id,
            'applicant_id' => $applicant->id,
            'status' => ScheduleApplicantStatus::Registered,
            'registered_at' => now(),
        ]);

        $service = app(NotificationService::class);
        $service->scheduleCreated($schedule);
        $service->scheduleChanged($schedule->refresh(), 'Ruangan berubah');
        $service->scheduleChanged($schedule->refresh(), 'Ruangan berubah');
        $service->scheduleUpcoming($schedule, $registration);
        $service->scheduleUpcoming($schedule, $registration);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'type' => 'schedule.created',
            'category' => 'assessment',
        ]);
        $this->assertSame(1, PlatformNotificationRecord::query()
            ->where('user_id', $asesi->id)
            ->where('type', 'schedule.changed')
            ->count());
        $this->assertSame(1, PlatformNotificationRecord::query()
            ->where('user_id', $asesi->id)
            ->where('type', 'schedule.upcoming')
            ->count());

        $assessorUser = User::factory()->withRole(UserRole::Asesor)->create();
        $assessor = Assessor::factory()->create([
            'user_id' => $assessorUser->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ]);

        $assignment = ScheduleAssessor::create([
            'assignment_number' => 'TGS-NOTIF-'.fake()->unique()->numerify('######'),
            'assessment_schedule_id' => $schedule->id,
            'assessor_id' => $assessor->id,
            'role' => AssessorAssignmentRole::LeadAssessor,
            'status' => AssessorAssignmentStatus::Offered,
            'assigned_at' => now(),
            'assigned_by' => $admin->id,
        ]);

        $service->assignmentCreated($assignment);
        $service->assignmentCreated($assignment);

        $this->assertSame(1, PlatformNotificationRecord::query()
            ->where('user_id', $assessorUser->id)
            ->where('type', 'assessor_assignment.created')
            ->where('notifiable_id', $assignment->id)
            ->count());
    }

    public function test_assessment_result_and_decision_notification_events(): void
    {
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        $mitra = Mitra::factory()->create();
        $tuk = Tuk::factory()->create(['mitra_id' => $mitra->id]);
        $scheme = Scheme::factory()->create();
        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $applicant = Applicant::factory()->create(['user_id' => $asesi->id]);
        $registration = Registration::factory()->verified()->create([
            'applicant_id' => $applicant->id,
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ]);

        $assessorUser = User::factory()->withRole(UserRole::Asesor)->create();
        $assessor = Assessor::factory()->create([
            'user_id' => $assessorUser->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ]);

        $assessment = Assessment::factory()->create(['registration_id' => $registration->id]);
        $result = AssessmentResult::create([
            'assessment_id' => $assessment->id,
            'result_number' => 'HAS-NOTIF-'.Str::upper(Str::random(6)),
            'registration_id' => $registration->id,
            'scheme_id' => $scheme->id,
            'lead_assessor_id' => $assessor->id,
            'result_status' => AssessmentResultStatus::Submitted,
            'version_number' => 1,
            'created_by' => $assessorUser->id,
        ]);

        $service = app(NotificationService::class);
        $service->assessmentResultSubmitted($result);
        $service->assessmentResultSubmitted($result);
        $service->assessmentResultReturned($result, 'Bukti belum lengkap');

        $this->assertSame(1, PlatformNotificationRecord::query()
            ->where('user_id', $admin->id)
            ->where('type', 'assessment_result.submitted')
            ->count());
        $this->assertDatabaseHas('notifications', [
            'user_id' => $assessorUser->id,
            'type' => 'assessment_result.returned',
            'category' => 'assessment',
        ]);

        $decision = CertificationDecision::factory()->competent()->create([
            'registration_id' => $registration->id,
        ]);

        $service->certificationDecisionDecided($decision);
        $service->certificationDecisionDecided($decision);

        $this->assertSame(1, PlatformNotificationRecord::query()
            ->where('user_id', $asesi->id)
            ->where('type', 'certification_decision.decided')
            ->count());
    }

    public function test_certificate_observer_emits_lifecycle_notifications(): void
    {
        $mitra = Mitra::factory()->create();
        $tuk = Tuk::factory()->create(['mitra_id' => $mitra->id]);
        $scheme = Scheme::factory()->create();
        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $applicant = Applicant::factory()->create(['user_id' => $asesi->id]);
        $registration = Registration::factory()->verified()->create([
            'applicant_id' => $applicant->id,
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ]);
        $decision = CertificationDecision::factory()->competent()->create([
            'registration_id' => $registration->id,
        ]);

        $certificate = Certificate::factory()->create([
            'certification_decision_id' => $decision->id,
            'registration_id' => $registration->id,
            'applicant_id' => $applicant->id,
            'scheme_id' => $scheme->id,
            'status' => CertificateStatus::Issued,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $asesi->id,
            'type' => 'certificate.issued',
            'notifiable_id' => $certificate->id,
        ]);

        $certificate->refresh()->forceFill(['file_path' => 'certificates/uji.pdf'])->save();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $asesi->id,
            'type' => 'certificate.ready',
            'notifiable_id' => $certificate->id,
        ]);

        $certificate->refresh()->forceFill([
            'status' => CertificateStatus::Suspended,
            'revocation_reason' => 'Penangguhan sementara',
        ])->save();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $asesi->id,
            'type' => 'certificate.suspended',
            'notifiable_id' => $certificate->id,
        ]);

        $certificate->refresh()->forceFill([
            'status' => CertificateStatus::Revoked,
            'revoked_at' => now(),
            'revocation_reason' => 'Pencabutan permanen',
        ])->save();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $asesi->id,
            'type' => 'certificate.revoked',
            'notifiable_id' => $certificate->id,
        ]);

        $replacementDecision = CertificationDecision::factory()->competent()->create([
            'registration_id' => $registration->id,
            'version_number' => 2,
            'is_current' => false,
        ]);

        $replacement = Certificate::factory()->create([
            'certification_decision_id' => $replacementDecision->id,
            'registration_id' => $registration->id,
            'applicant_id' => $applicant->id,
            'scheme_id' => $scheme->id,
            'status' => CertificateStatus::Issued,
        ]);

        $certificate->refresh()->forceFill([
            'metadata' => ['replacement_certificate_id' => $replacement->id],
        ])->save();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $asesi->id,
            'type' => 'certificate.replaced',
            'notifiable_id' => $certificate->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function invoiceContext(): array
    {
        $mitra = Mitra::factory()->create();
        $tuk = Tuk::factory()->create(['mitra_id' => $mitra->id]);
        $scheme = Scheme::factory()->create();
        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $applicant = Applicant::factory()->create(['user_id' => $asesi->id]);
        $registration = Registration::factory()->verified()->create([
            'applicant_id' => $applicant->id,
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ]);

        return compact('mitra', 'tuk', 'scheme', 'asesi', 'applicant', 'registration');
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private function issuedInvoice(array $ctx, CarbonInterface $dueDate): Invoice
    {
        return Invoice::factory()->issued()->create([
            'registration_id' => $ctx['registration']->id,
            'applicant_id' => $ctx['applicant']->id,
            'scheme_id' => $ctx['scheme']->id,
            'mitra_id' => $ctx['mitra']->id,
            'tuk_id' => $ctx['tuk']->id,
            'invoice_date' => now()->toDateString(),
            'due_date' => $dueDate->toDateString(),
        ]);
    }
}
