<?php

namespace Tests\Feature\WhatsAppNotification;

use App\Modules\WhatsAppNotification\Enums\WhatsAppMessageStatus;
use App\Modules\WhatsAppNotification\Models\WhatsAppMessageTemplate;
use App\Modules\WhatsAppNotification\Models\WhatsAppNotificationLog;
use App\Modules\WhatsAppNotification\Services\WhatsAppNotificationService;

class NotificationFlowTest extends WhatsAppNotificationTestCase
{
    public function test_admin_prepares_notification_with_rendered_message_and_snapshots(): void
    {
        $admin = $this->adminLsp(['phone' => '0812-3456-7890']);
        $data = $this->registration([
            'registration_number' => 'REG-WA-0001',
        ], [
            'name' => 'Siti Aminah',
            'phone' => '081298765432',
            'whatsapp' => '0813 7777 8888',
        ]);
        $template = WhatsAppMessageTemplate::query()->where('category', 'pendaftaran')->firstOrFail();

        $response = $this->actingAs($admin)
            ->post(route('whatsapp.send.store'), [
                'registration_id' => $data['registration']->id,
                'template_id' => $template->id,
            ]);

        $log = WhatsAppNotificationLog::query()->sole();
        $response->assertRedirect(route('whatsapp.logs.show', $log));

        $this->assertSame(WhatsAppMessageStatus::Prepared, $log->status);
        $this->assertNotNull($log->prepared_at);
        $this->assertSame('6281234567890', $log->sender_phone_snapshot);
        $this->assertSame('6281377778888', $log->recipient_phone_snapshot);
        $this->assertSame('admin_lsp', $log->sender_role);
        $this->assertSame($admin->id, $log->sender_user_id);
        $this->assertStringContainsString('Siti Aminah', $log->message_body);
        $this->assertStringContainsString('REG-WA-0001', $log->message_body);
        $this->assertStringContainsString('Skema Uji WhatsApp', $log->message_body);
        $this->assertStringNotContainsString('{nama_asesi}', $log->message_body);
        $this->assertStringContainsString('applicants.whatsapp', (string) $log->metadata['recipient_source']);
        $this->assertSame($template->name, $log->metadata['template_name']);
        $this->assertTrue($log->metadata['manual_confirmation_required']);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'whatsapp.notification.prepare',
            'entity_id' => $log->id,
        ]);
    }

    public function test_recipient_phone_falls_back_to_applicant_phone_when_whatsapp_is_empty(): void
    {
        $admin = $this->adminLsp();
        $data = $this->registration([], [
            'whatsapp' => null,
            'phone' => '0812-9876-5432',
        ]);
        $template = WhatsAppMessageTemplate::query()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('whatsapp.send.store'), [
                'registration_id' => $data['registration']->id,
                'template_id' => $template->id,
            ])
            ->assertRedirect();

        $log = WhatsAppNotificationLog::query()->sole();
        $this->assertSame('6281298765432', $log->recipient_phone_snapshot);
        $this->assertStringContainsString('applicants.phone', (string) $log->metadata['recipient_source']);
    }

    public function test_prepare_rejects_missing_or_invalid_recipient_phone(): void
    {
        $admin = $this->adminLsp();
        $data = $this->registration([], ['whatsapp' => null, 'phone' => null]);
        $template = WhatsAppMessageTemplate::query()->firstOrFail();

        $this->actingAs($admin)
            ->from(route('whatsapp.send.index'))
            ->post(route('whatsapp.send.store'), [
                'registration_id' => $data['registration']->id,
                'template_id' => $template->id,
            ])
            ->assertRedirect(route('whatsapp.send.index'))
            ->assertSessionHasErrors('recipient_phone');

        $this->assertSame(0, WhatsAppNotificationLog::query()->count());

        $invalid = $this->registration([], ['whatsapp' => 'abc', 'phone' => '123']);

        $this->actingAs($admin)
            ->from(route('whatsapp.send.index'))
            ->post(route('whatsapp.send.store'), [
                'registration_id' => $invalid['registration']->id,
                'template_id' => $template->id,
            ])
            ->assertSessionHasErrors('recipient_phone');
    }

    public function test_prepare_rejects_empty_or_invalid_sender_phone(): void
    {
        $admin = $this->adminLsp(['phone' => null]);
        $data = $this->registration();
        $template = WhatsAppMessageTemplate::query()->firstOrFail();

        $this->actingAs($admin)
            ->from(route('whatsapp.send.index'))
            ->post(route('whatsapp.send.store'), [
                'registration_id' => $data['registration']->id,
                'template_id' => $template->id,
            ])
            ->assertSessionHasErrors('sender_phone');

        $this->assertSame(0, WhatsAppNotificationLog::query()->count());
    }

    public function test_inactive_template_is_rejected(): void
    {
        $admin = $this->adminLsp();
        $data = $this->registration();
        $template = WhatsAppMessageTemplate::query()->firstOrFail();
        $template->forceFill(['is_active' => false])->save();

        $this->actingAs($admin)
            ->from(route('whatsapp.send.preview', $data['registration']))
            ->post(route('whatsapp.send.store'), [
                'registration_id' => $data['registration']->id,
                'template_id' => $template->id,
            ])
            ->assertSessionHasErrors('template_id');

        $this->assertSame(0, WhatsAppNotificationLog::query()->count());
    }

    public function test_save_draft_creates_draft_and_draft_is_not_openable_until_confirmed_or_edited(): void
    {
        $admin = $this->adminLsp();
        $data = $this->registration();
        $template = WhatsAppMessageTemplate::query()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('whatsapp.send.store'), [
                'registration_id' => $data['registration']->id,
                'template_id' => $template->id,
                'save_draft' => '1',
            ])
            ->assertRedirect();

        $log = WhatsAppNotificationLog::query()->sole();
        $this->assertSame(WhatsAppMessageStatus::Draft, $log->status);
        $this->assertNull($log->prepared_at);

        $this->actingAs($admin)
            ->post(route('whatsapp.logs.open', $log))
            ->assertSessionHasErrors('status');

        $this->assertSame(WhatsAppMessageStatus::Draft, $log->refresh()->status);
    }

    public function test_bulk_prepare_creates_separate_log_per_valid_recipient_and_reports_errors(): void
    {
        $admin = $this->adminLsp();
        $valid = $this->registration([], ['name' => 'Asesi Valid', 'phone' => '081200000001']);
        $invalid = $this->registration([], ['name' => 'Asesi Tanpa Nomor', 'phone' => null, 'whatsapp' => null]);
        $template = WhatsAppMessageTemplate::query()->firstOrFail();

        $response = $this->actingAs($admin)
            ->post(route('whatsapp.send.store'), [
                'registration_ids' => [$valid['registration']->id, $invalid['registration']->id],
                'template_id' => $template->id,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('batch_errors');
        $batchId = $response->getSession()->get('batch_errors') !== null
            ? WhatsAppNotificationLog::query()->sole()->metadata['batch_id']
            : null;

        $this->assertNotNull($batchId);
        $response->assertRedirect(route('whatsapp.send.index', ['batch' => $batchId]));

        $log = WhatsAppNotificationLog::query()->sole();
        $this->assertSame($valid['registration']->id, $log->registration_id);
        $this->assertSame(WhatsAppMessageStatus::Prepared, $log->status);
        $this->assertArrayHasKey($invalid['registration']->id, session('batch_errors'));

        $this->actingAs($admin)
            ->get(route('whatsapp.send.index', ['batch' => $batchId]))
            ->assertOk()
            ->assertSee('Hasil Penyiapan Batch')
            ->assertSee('Asesi Valid');
    }

    public function test_bulk_prepare_rejects_non_assigned_registration_for_assessor_without_blocking_valid_one(): void
    {
        $assessor = $this->assessor();
        $valid = $this->registration([], ['name' => 'Asesi Ditugaskan']);
        $other = $this->registration([], ['name' => 'Asesi Lain']);
        \App\Modules\Assessment\Models\Assessment::factory()->create([
            'registration_id' => $valid['registration']->id,
            'assessor_id' => $assessor['assessor']->id,
            'lead_assessor_id' => $assessor['assessor']->id,
        ]);
        $template = WhatsAppMessageTemplate::query()->firstOrFail();

        $response = $this->actingAs($assessor['user'])
            ->post(route('whatsapp.send.store'), [
                'registration_ids' => [$valid['registration']->id, $other['registration']->id],
                'template_id' => $template->id,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('batch_errors');
        $this->assertArrayHasKey($other['registration']->id, session('batch_errors'));
        $this->assertSame(1, WhatsAppNotificationLog::query()->count());
        $this->assertSame($valid['registration']->id, WhatsAppNotificationLog::query()->sole()->registration_id);
    }

    public function test_open_marks_opened_and_redirects_to_https_wa_me_url_with_encoded_message(): void
    {
        $admin = $this->adminLsp();
        $data = $this->registration([], ['name' => 'Budi Santoso', 'phone' => '081298765432']);
        $template = WhatsAppMessageTemplate::query()->where('category', 'penjadwalan')->firstOrFail();

        $this->actingAs($admin)->post(route('whatsapp.send.store'), [
            'registration_id' => $data['registration']->id,
            'template_id' => $template->id,
            'message' => "Halo {nama_asesi},\nJadwal: {tanggal_uji} & waktu {waktu_uji}.",
        ])->assertRedirect();

        $log = WhatsAppNotificationLog::query()->sole();
        $this->assertStringContainsString('Halo Budi Santoso', $log->message_body);

        $response = $this->actingAs($admin)->post(route('whatsapp.logs.open', $log));
        $response->assertStatus(302);
        $location = (string) $response->headers->get('Location');

        $this->assertStringStartsWith('https://wa.me/6281298765432?text=', $location);
        $this->assertStringContainsString(rawurlencode("Halo Budi Santoso,\nJadwal:"), $location);
        $this->assertStringContainsString('%26', $location);

        $log->refresh();
        $this->assertSame(WhatsAppMessageStatus::Opened, $log->status);
        $this->assertNotNull($log->opened_at);
        $this->assertArrayHasKey('opened_by', $log->metadata);
    }

    public function test_manual_confirmation_requires_checkbox_and_is_not_automatic_delivery_proof(): void
    {
        $admin = $this->adminLsp();
        $data = $this->registration();
        $template = WhatsAppMessageTemplate::query()->firstOrFail();
        $log = app(WhatsAppNotificationService::class)->prepare($admin, $data['registration'], $template);

        $this->actingAs($admin)
            ->from(route('whatsapp.logs.show', $log))
            ->post(route('whatsapp.logs.confirm', $log), [
                'confirmation_note' => 'Sudah dikirim.',
            ])
            ->assertSessionHasErrors('confirmed');

        $this->assertSame(WhatsAppMessageStatus::Prepared, $log->refresh()->status);
        $this->assertNull($log->confirmed_sent_at);

        $this->actingAs($admin)
            ->post(route('whatsapp.logs.open', $log));

        $this->actingAs($admin)
            ->post(route('whatsapp.logs.confirm', $log), [
                'confirmed' => '1',
                'confirmation_note' => 'Sudah saya kirim dari WhatsApp pribadi.',
            ])
            ->assertRedirect(route('whatsapp.logs.show', $log))
            ->assertSessionHasNoErrors();

        $log->refresh();
        $this->assertSame(WhatsAppMessageStatus::ConfirmedSent, $log->status);
        $this->assertNotNull($log->confirmed_sent_at);
        $this->assertSame('Sudah saya kirim dari WhatsApp pribadi.', $log->confirmation_note);
        $this->assertTrue($log->metadata['manual_confirmation_only']);
        $this->assertSame($admin->id, $log->metadata['confirmed_by']);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'whatsapp.notification.confirm_manual',
            'entity_id' => $log->id,
        ]);

        // Setelah confirmed_sent, pesan tidak dapat dibuka/diubah/dibatalkan lagi.
        $this->actingAs($admin)
            ->put(route('whatsapp.logs.update', $log), ['message' => 'Ubah'])
            ->assertSessionHasErrors('message');
        $this->actingAs($admin)
            ->post(route('whatsapp.logs.cancel', $log))
            ->assertSessionHasErrors('status');
    }

    public function test_cancel_records_reason_and_blocks_further_open_or_confirm(): void
    {
        $admin = $this->adminLsp();
        $data = $this->registration();
        $template = WhatsAppMessageTemplate::query()->firstOrFail();
        $log = app(WhatsAppNotificationService::class)->prepare($admin, $data['registration'], $template);

        $this->actingAs($admin)
            ->post(route('whatsapp.logs.cancel', $log), ['reason' => 'Salah penerima.'])
            ->assertRedirect(route('whatsapp.logs.show', $log));

        $log->refresh();
        $this->assertSame(WhatsAppMessageStatus::Cancelled, $log->status);
        $this->assertSame('Salah penerima.', $log->metadata['cancellation_reason']);
        $this->assertSame($admin->id, $log->metadata['cancelled_by']);

        $this->actingAs($admin)
            ->post(route('whatsapp.logs.open', $log))
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->post(route('whatsapp.logs.confirm', $log), ['confirmed' => '1'])
            ->assertSessionHasErrors('status');

        $this->assertSame(WhatsAppMessageStatus::Cancelled, $log->refresh()->status);
    }

    public function test_message_can_be_edited_only_before_opened_and_placeholders_are_rendered(): void
    {
        $admin = $this->adminLsp();
        $data = $this->registration([], ['name' => 'Dewi Lestari']);
        $template = WhatsAppMessageTemplate::query()->firstOrFail();
        $log = app(WhatsAppNotificationService::class)->prepare($admin, $data['registration'], $template);

        $this->actingAs($admin)
            ->put(route('whatsapp.logs.update', $log), [
                'message' => "Halo {nama_asesi},\nNomor {nomor_pendaftaran}.",
            ])
            ->assertRedirect(route('whatsapp.logs.show', $log));

        $log->refresh();
        $this->assertSame("Halo Dewi Lestari,\nNomor {$data['registration']->registration_number}.", $log->message_body);
        $this->assertTrue($log->metadata['message_edited']);

        $this->actingAs($admin)->post(route('whatsapp.logs.open', $log))->assertStatus(302);

        $this->actingAs($admin)
            ->put(route('whatsapp.logs.update', $log), ['message' => 'Terlambat diubah'])
            ->assertSessionHasErrors('message');
    }

    public function test_snapshots_do_not_change_when_master_data_changes_or_template_is_deleted(): void
    {
        $admin = $this->adminLsp(['phone' => '081234567890']);
        $data = $this->registration([], ['name' => 'Nama Awal', 'phone' => '081298765432', 'whatsapp' => null]);
        $template = WhatsAppMessageTemplate::query()->firstOrFail();
        $originalTemplateName = $template->name;
        $log = app(WhatsAppNotificationService::class)->prepare($admin, $data['registration'], $template);

        $originalMessage = $log->message_body;

        $admin->forceFill(['phone' => '080000000000'])->save();
        $data['applicant']->forceFill(['name' => 'Nama Berubah', 'phone' => '080000000001'])->save();
        $template->forceFill(['body' => 'Body berubah total', 'name' => 'Nama Template Berubah'])->save();

        $log->refresh();
        $this->assertSame('6281234567890', $log->sender_phone_snapshot);
        $this->assertSame('6281298765432', $log->recipient_phone_snapshot);
        $this->assertSame($originalMessage, $log->message_body);
        $this->assertSame($originalTemplateName, $log->metadata['template_name']);

        $template->delete();
        $log->refresh();
        $this->assertNull($log->template_id);
        $this->assertSame($originalTemplateName, $log->metadata['template_name']);
    }

    public function test_prune_command_deletes_old_logs_and_keeps_recent_ones(): void
    {
        $admin = $this->adminLsp();
        $data = $this->registration();
        $template = WhatsAppMessageTemplate::query()->firstOrFail();
        $service = app(WhatsAppNotificationService::class);

        $old = $service->prepare($admin, $data['registration'], $template);
        $recent = $service->prepare($admin, $data['registration'], $template);

        \Illuminate\Support\Facades\DB::table('whatsapp_notification_logs')
            ->where('id', $old->id)
            ->update(['created_at' => now()->subDays(400)]);

        $this->artisan('whatsapp:prune-logs', ['--days' => 365])
            ->expectsOutputToContain('1 log dihapus')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('whatsapp_notification_logs', ['id' => $old->id]);
        $this->assertDatabaseHas('whatsapp_notification_logs', ['id' => $recent->id]);
    }

    public function test_preview_page_shows_sender_recipient_progress_and_editable_message(): void
    {
        $admin = $this->adminLsp(['name' => 'Admin Pratinjau']);
        $data = $this->registration([], ['name' => 'Asesi Pratinjau']);

        $this->actingAs($admin)
            ->get(route('whatsapp.send.preview', $data['registration']))
            ->assertOk()
            ->assertSee('Admin Pratinjau')
            ->assertSee('Asesi Pratinjau')
            ->assertSee('6281234567890')
            ->assertSee('6281298765432')
            ->assertSee('Progress Sertifikasi')
            ->assertSee('Pesan WhatsApp');
    }

    public function test_dashboard_shows_status_statistics_and_filters(): void
    {
        $admin = $this->adminLsp();
        $data = $this->registration();
        $template = WhatsAppMessageTemplate::query()->firstOrFail();
        $service = app(WhatsAppNotificationService::class);

        $prepared = $service->prepare($admin, $data['registration'], $template);
        $draft = $service->prepare($admin, $data['registration'], $template, null, true);
        $cancelled = $service->prepare($admin, $data['registration'], $template);
        $service->cancel($admin, $cancelled, 'Batal uji');

        $this->actingAs($admin)
            ->get(route('whatsapp.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard WhatsApp')
            ->assertSee('Disiapkan')
            ->assertSee('Konfirmasi Manual')
            ->assertSee('Bukan bukti pengiriman otomatis');

        $this->actingAs($admin)
            ->get(route('whatsapp.dashboard', ['status' => 'cancelled']))
            ->assertOk()
            ->assertSee($data['registration']->registration_number);

        $this->assertDatabaseHas('whatsapp_notification_logs', ['id' => $prepared->id]);
        $this->assertDatabaseHas('whatsapp_notification_logs', ['id' => $draft->id]);
    }

    public function test_history_export_streams_csv_with_formula_protection_and_audit(): void
    {
        $admin = $this->adminLsp();
        $data = $this->registration([], ['name' => '=HYPERLINK("http://evil")']);
        $template = WhatsAppMessageTemplate::query()->firstOrFail();
        $service = app(WhatsAppNotificationService::class);
        $service->prepare($admin, $data['registration'], $template, '@cmd');

        $response = $this->actingAs($admin)->get(route('whatsapp.history.export'));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $content = $response->streamedContent();
        $this->assertStringContainsString('ID,Dibuat,Status', $content);
        $this->assertStringContainsString("'=HYPERLINK", $content);
        $this->assertStringContainsString("'@cmd", $content);

        $this->assertDatabaseHas('audit_logs', ['action' => 'whatsapp.history.export']);
    }
}
