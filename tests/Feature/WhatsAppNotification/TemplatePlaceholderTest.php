<?php

namespace Tests\Feature\WhatsAppNotification;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\WhatsAppNotification\Models\WhatsAppMessageTemplate;
use App\Modules\WhatsAppNotification\Services\TemplatePlaceholderService;
use Illuminate\Validation\ValidationException;

class TemplatePlaceholderTest extends WhatsAppNotificationTestCase
{
    public function test_migration_seeds_thirteen_active_default_templates(): void
    {
        $this->assertSame(13, WhatsAppMessageTemplate::query()->count());
        $this->assertSame(13, WhatsAppMessageTemplate::query()->where('is_active', true)->count());
        $this->assertSame(13, WhatsAppMessageTemplate::query()->distinct()->count('name'));
    }

    public function test_every_default_template_uses_only_allowed_placeholders_and_has_subject(): void
    {
        $placeholders = app(TemplatePlaceholderService::class);
        $allowed = array_keys(TemplatePlaceholderService::ALLOWED);

        $this->assertCount(15, $allowed);

        foreach (WhatsAppMessageTemplate::query()->get() as $template) {
            $this->assertNotEmpty($template->subject, "Template {$template->name} harus memiliki subjek/judul.");
            $this->assertSame([], $placeholders->unknown($template->body), "Template {$template->name} memuat placeholder asing.");
            $this->assertNotEmpty($template->placeholderKeys(), "Template {$template->name} harus mendeklarasikan placeholder.");
            $this->assertSame([], array_values(array_diff($template->placeholderKeys(), $allowed)));
        }
    }

    public function test_placeholders_are_replaced_and_missing_values_become_dash(): void
    {
        $service = app(TemplatePlaceholderService::class);
        $body = 'Halo {nama_asesi}, nomor {nomor_pendaftaran} skema {nama_skema}, TUK {nama_tuk}, nihil {nomor_sertifikat}.';
        $rendered = $service->render($body, [
            'nama_asesi' => 'Budi',
            'nomor_pendaftaran' => 'REG-001',
            'nama_skema' => 'Operator',
            'nama_tuk' => 'TUK Jakarta',
            'nomor_sertifikat' => '',
        ]);

        $this->assertSame('Halo Budi, nomor REG-001 skema Operator, TUK TUK Jakarta, nihil -.', $rendered);
    }

    public function test_unknown_placeholder_is_rejected(): void
    {
        $service = app(TemplatePlaceholderService::class);

        try {
            $service->assertValid('Halo {nama_asesi}, NIK {nik_asesi}.');
            $this->fail('Placeholder asing seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('nik_asesi', implode(' ', $exception->errors()['message'] ?? []));
        }
    }

    public function test_allowed_placeholder_list_restricts_template_rendering(): void
    {
        $service = app(TemplatePlaceholderService::class);

        $this->expectException(ValidationException::class);
        $service->assertValid('Halo {nama_asesi} {nomor_pendaftaran}', ['nama_asesi']);
    }

    public function test_unknown_placeholder_inside_braces_is_detected(): void
    {
        $service = app(TemplatePlaceholderService::class);

        $this->assertSame(['foo', 'bar'], $service->unknown('Halo {foo} {nama_asesi} {bar}'));
        $this->assertSame(['nama_asesi'], $service->extract('Halo {nama_asesi} {foo}'));
    }

    public function test_admin_can_create_update_and_delete_template_with_audit_log(): void
    {
        $admin = $this->superadmin(['email' => 'superadmin.template@example.test']);

        $this->actingAs($admin)
            ->post(route('whatsapp.templates.store'), [
                'name' => 'Template Uji Baru',
                'category' => 'asesmen',
                'subject' => 'Subjek Uji',
                'body' => "Halo {nama_asesi},\nJadwal {tanggal_uji} pukul {waktu_uji}.",
                'allowed_placeholders' => ['nama_asesi', 'tanggal_uji', 'waktu_uji'],
                'is_active' => '1',
            ])
            ->assertRedirect(route('whatsapp.templates.index'))
            ->assertSessionHasNoErrors();

        $template = WhatsAppMessageTemplate::query()->where('name', 'Template Uji Baru')->firstOrFail();
        $this->assertSame(['nama_asesi', 'tanggal_uji', 'waktu_uji'], $template->placeholderKeys());
        $this->assertTrue($template->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'whatsapp.template.create',
            'entity_type' => 'whatsapp_message_template',
            'entity_id' => $template->id,
        ]);

        $this->actingAs($admin)
            ->put(route('whatsapp.templates.update', $template), [
                'name' => 'Template Uji Baru',
                'category' => 'asesmen',
                'subject' => 'Subjek Diperbarui',
                'body' => 'Halo {nama_asesi}, subjek baru.',
                'allowed_placeholders' => ['nama_asesi'],
                'is_active' => '0',
            ])
            ->assertRedirect(route('whatsapp.templates.index'))
            ->assertSessionHasNoErrors();

        $template->refresh();
        $this->assertSame('Subjek Diperbarui', $template->subject);
        $this->assertFalse($template->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'whatsapp.template.update',
            'entity_type' => 'whatsapp_message_template',
            'entity_id' => $template->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('whatsapp.templates.destroy', $template))
            ->assertRedirect(route('whatsapp.templates.index'));

        $this->assertDatabaseMissing('whatsapp_message_templates', ['id' => $template->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'whatsapp.template.delete',
            'entity_type' => 'whatsapp_message_template',
            'entity_id' => $template->id,
        ]);
        $this->assertGreaterThanOrEqual(1, AuditLog::query()->where('action', 'whatsapp.template.update')->count());
    }

    public function test_template_validation_rejects_unknown_and_mismatched_placeholders(): void
    {
        $admin = $this->adminLsp(['email' => 'admin.template@example.test']);

        $this->actingAs($admin)
            ->from(route('whatsapp.templates.create'))
            ->post(route('whatsapp.templates.store'), [
                'name' => 'Template Invalid',
                'category' => 'pendaftaran',
                'body' => 'Halo {nama_asesi} {tidak_dikenal}',
                'is_active' => '1',
            ])
            ->assertRedirect(route('whatsapp.templates.create'))
            ->assertSessionHasErrors('body');

        $this->actingAs($admin)
            ->from(route('whatsapp.templates.create'))
            ->post(route('whatsapp.templates.store'), [
                'name' => 'Template Mismatch',
                'category' => 'pendaftaran',
                'body' => 'Halo {nama_asesi} {nama_skema}',
                'allowed_placeholders' => ['nama_asesi'],
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('allowed_placeholders');

        $this->assertSame(13, WhatsAppMessageTemplate::query()->count());
    }

    public function test_assessor_can_view_templates_but_cannot_manage_them(): void
    {
        $assessor = $this->assessor(['email' => 'asesor.template@example.test'])['user'];

        $this->actingAs($assessor)
            ->get(route('whatsapp.templates.index'))
            ->assertOk()
            ->assertSee('Template Pesan WhatsApp');

        $this->actingAs($assessor)
            ->get(route('whatsapp.templates.create'))
            ->assertForbidden();

        $template = WhatsAppMessageTemplate::query()->firstOrFail();

        $this->actingAs($assessor)
            ->put(route('whatsapp.templates.update', $template), [
                'name' => 'Hack',
                'category' => 'pendaftaran',
                'body' => 'Hack',
            ])
            ->assertForbidden();

        $this->actingAs($assessor)
            ->delete(route('whatsapp.templates.destroy', $template))
            ->assertForbidden();
    }

    public function test_admin_lsp_without_template_manage_permission_cannot_manage_templates(): void
    {
        $admin = $this->adminLsp(['email' => 'admin.nomanage@example.test']);
        $role = \Spatie\Permission\Models\Role::findByName(UserRole::AdminLsp->value, 'web');
        $role->revokePermissionTo('whatsapp.template.manage');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $admin->refresh();
        $this->assertFalse($admin->can('whatsapp.template.manage'));

        $this->actingAs($admin)
            ->get(route('whatsapp.templates.create'))
            ->assertForbidden();
    }
}
