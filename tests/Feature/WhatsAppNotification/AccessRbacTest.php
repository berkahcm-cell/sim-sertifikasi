<?php

namespace Tests\Feature\WhatsAppNotification;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\WhatsAppNotification\Models\WhatsAppMessageTemplate;
use App\Modules\WhatsAppNotification\Models\WhatsAppNotificationLog;
use App\Modules\WhatsAppNotification\Services\WhatsAppNotificationService;

class AccessRbacTest extends WhatsAppNotificationTestCase
{
    public function test_admin_lsp_can_access_all_whatsapp_pages(): void
    {
        $admin = $this->adminLsp();

        foreach ([
            route('whatsapp.dashboard'),
            route('whatsapp.send.index'),
            route('whatsapp.progress.index'),
            route('whatsapp.templates.index'),
            route('whatsapp.history.index'),
            route('whatsapp.sender.edit'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_superadmin_can_access_all_whatsapp_pages(): void
    {
        $superadmin = $this->superadmin();

        $this->actingAs($superadmin)->get(route('whatsapp.dashboard'))->assertOk();
        $this->actingAs($superadmin)->get(route('whatsapp.templates.create'))->assertOk();
        $this->actingAs($superadmin)->get(route('whatsapp.history.export'))->assertOk();
    }

    public function test_admin_mitra_admin_tuk_direktur_and_asesi_are_forbidden(): void
    {
        foreach ([
            User::factory()->withRole(UserRole::AdminMitra)->create(),
            User::factory()->withRole(UserRole::AdminTuk)->create(),
            User::factory()->withRole(UserRole::Direktur)->create(),
            User::factory()->withRole(UserRole::Asesi)->create(),
        ] as $user) {
            foreach ([
                route('whatsapp.dashboard'),
                route('whatsapp.send.index'),
                route('whatsapp.progress.index'),
                route('whatsapp.templates.index'),
                route('whatsapp.history.index'),
                route('whatsapp.sender.edit'),
            ] as $url) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('whatsapp.dashboard'))->assertRedirect(route('login'));
        $this->get(route('whatsapp.history.index'))->assertRedirect(route('login'));
    }

    public function test_rbac_matrix_only_grants_whatsapp_permissions_to_intended_roles(): void
    {
        $admin = $this->adminLsp();
        $assessor = $this->assessor()['user'];
        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create();
        $adminTuk = User::factory()->withRole(UserRole::AdminTuk)->create();

        $this->assertTrue($admin->can('whatsapp.view'));
        $this->assertTrue($admin->can('whatsapp.send.admin'));
        $this->assertTrue($admin->can('whatsapp.template.manage'));
        $this->assertTrue($admin->can('whatsapp.history.export'));

        $this->assertTrue($assessor->can('whatsapp.view'));
        $this->assertTrue($assessor->can('whatsapp.send.assessor'));
        $this->assertFalse($assessor->can('whatsapp.send.admin'));
        $this->assertFalse($assessor->can('whatsapp.template.manage'));
        $this->assertFalse($assessor->can('whatsapp.history.export'));

        foreach ([$asesi, $adminMitra, $adminTuk] as $denied) {
            $this->assertFalse($denied->can('whatsapp.view'));
            $this->assertFalse($denied->can('whatsapp.send.admin'));
            $this->assertFalse($denied->can('whatsapp.send.assessor'));
            $this->assertFalse($denied->can('whatsapp.history.view'));
        }
    }

    public function test_assessor_can_only_preview_and_send_for_assigned_registrations(): void
    {
        $assessor = $this->assessor();
        $assigned = $this->registration();

        Assessment::factory()->create([
            'registration_id' => $assigned['registration']->id,
            'assessor_id' => $assessor['assessor']->id,
            'lead_assessor_id' => $assessor['assessor']->id,
        ]);

        $unassigned = $this->registration([
            'registration_number' => 'REG-WA-UNASSIGNED',
        ], ['name' => 'Asesi Tidak Ditugaskan']);

        $this->actingAs($assessor['user'])
            ->get(route('whatsapp.send.index'))
            ->assertOk()
            ->assertSee($assigned['applicant']->name)
            ->assertDontSee($unassigned['applicant']->name);

        $this->actingAs($assessor['user'])
            ->get(route('whatsapp.send.preview', $assigned['registration']))
            ->assertOk();

        // IDOR: menebak ID pendaftaran yang tidak ditugaskan harus ditolak di server.
        $this->actingAs($assessor['user'])
            ->get(route('whatsapp.send.preview', $unassigned['registration']))
            ->assertForbidden();

        $template = WhatsAppMessageTemplate::query()->firstOrFail();

        $this->actingAs($assessor['user'])
            ->post(route('whatsapp.send.store'), [
                'registration_id' => $unassigned['registration']->id,
                'template_id' => $template->id,
            ])
            ->assertForbidden();

        $this->assertSame(0, WhatsAppNotificationLog::query()->count());

        $this->actingAs($assessor['user'])
            ->post(route('whatsapp.send.store'), [
                'registration_id' => $assigned['registration']->id,
                'template_id' => $template->id,
            ])
            ->assertRedirect();

        $log = WhatsAppNotificationLog::query()->sole();
        $this->assertSame($assigned['registration']->id, $log->registration_id);
        $this->assertSame($assessor['user']->id, $log->sender_user_id);
    }

    public function test_assessor_without_assessor_profile_cannot_send(): void
    {
        $user = User::factory()->withRole(UserRole::Asesor)->create([
            'phone' => '081111111111',
        ]);
        $data = $this->registration();
        $template = WhatsAppMessageTemplate::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('whatsapp.send.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('whatsapp.send.store'), [
                'registration_id' => $data['registration']->id,
                'template_id' => $template->id,
            ])
            ->assertForbidden();
    }

    public function test_assessor_sender_number_comes_from_assessors_table_not_users_phone(): void
    {
        $assessor = $this->assessor([
            'phone' => '089999999999',
        ], [
            'phone' => '081111111111',
        ]);
        $data = $this->registration();
        $template = WhatsAppMessageTemplate::query()->firstOrFail();

        Assessment::factory()->create([
            'registration_id' => $data['registration']->id,
            'assessor_id' => $assessor['assessor']->id,
            'lead_assessor_id' => $assessor['assessor']->id,
        ]);

        $this->actingAs($assessor['user'])
            ->post(route('whatsapp.send.store'), [
                'registration_id' => $data['registration']->id,
                'template_id' => $template->id,
            ])
            ->assertRedirect();

        $log = WhatsAppNotificationLog::query()->sole();
        $this->assertSame('6281111111111', $log->sender_phone_snapshot);
        $this->assertSame('asesor', $log->sender_role);
        $this->assertSame($assessor['assessor']->id, $log->assessor_id);
        $this->assertStringContainsString('assessors.phone', (string) ($log->metadata['sender_source'] ?? ''));
    }

    public function test_sender_setting_updates_assessor_phone_for_assessor_and_user_phone_for_admin(): void
    {
        $assessor = $this->assessor(['phone' => '089999999999'], ['phone' => '081111111111']);
        $admin = $this->adminLsp(['phone' => '081234567890']);

        $this->actingAs($assessor['user'])
            ->put(route('whatsapp.sender.update'), ['phone' => '0813-2222-3333'])
            ->assertRedirect(route('whatsapp.sender.edit'))
            ->assertSessionHasNoErrors();

        $assessor['assessor']->refresh();
        $assessor['user']->refresh();
        $this->assertSame('6281322223333', $assessor['assessor']->phone);
        $this->assertSame('089999999999', $assessor['user']->phone);

        $this->actingAs($admin)
            ->put(route('whatsapp.sender.update'), ['phone' => '0856 4444 5555'])
            ->assertRedirect(route('whatsapp.sender.edit'));

        $admin->refresh();
        $this->assertSame('6285644445555', $admin->phone);

        $this->actingAs($admin)
            ->from(route('whatsapp.sender.edit'))
            ->put(route('whatsapp.sender.update'), ['phone' => 'bukan-nomor'])
            ->assertSessionHasErrors('phone');
    }

    public function test_assessor_only_sees_own_notification_history_and_cannot_view_others(): void
    {
        $assessorA = $this->assessor(
            ['email' => 'asesor.a@example.test', 'name' => 'User Asesor Alfa'],
            ['name' => 'Asesor Alfa'],
        );
        $assessorB = $this->assessor(
            ['email' => 'asesor.b@example.test', 'name' => 'User Asesor Beta'],
            ['name' => 'Asesor Beta'],
        );
        $admin = $this->adminLsp();
        $data = $this->registration();
        $template = WhatsAppMessageTemplate::query()->firstOrFail();

        Assessment::factory()->create([
            'registration_id' => $data['registration']->id,
            'assessor_id' => $assessorA['assessor']->id,
            'lead_assessor_id' => $assessorA['assessor']->id,
        ]);
        Assessment::factory()->create([
            'registration_id' => $data['registration']->id,
            'assessor_id' => $assessorB['assessor']->id,
        ]);

        $service = app(WhatsAppNotificationService::class);
        $logA = $service->prepare($assessorA['user'], $data['registration'], $template);
        $logB = $service->prepare($assessorB['user'], $data['registration'], $template);
        $logAdmin = $service->prepare($admin, $data['registration'], $template);

        $this->actingAs($assessorA['user'])
            ->get(route('whatsapp.history.index'))
            ->assertOk()
            ->assertSee('Asesor Alfa')
            ->assertDontSee('Asesor Beta');

        $this->actingAs($assessorA['user'])
            ->get(route('whatsapp.logs.show', $logA))
            ->assertOk();

        $this->actingAs($assessorA['user'])
            ->get(route('whatsapp.logs.show', $logB))
            ->assertForbidden();

        $this->actingAs($assessorA['user'])
            ->get(route('whatsapp.logs.show', $logAdmin))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('whatsapp.history.index'))
            ->assertOk();

        $this->actingAs($assessorA['user'])
            ->get(route('whatsapp.history.export'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('whatsapp.progress.show', $data['registration']))
            ->assertOk();

        $this->actingAs($assessorB['user'])
            ->get(route('whatsapp.progress.show', $data['registration']))
            ->assertOk();

        $unassigned = $this->assessor(['email' => 'asesor.c@example.test']);
        $this->actingAs($unassigned['user'])
            ->get(route('whatsapp.progress.show', $data['registration']))
            ->assertForbidden();
    }

    public function test_other_sender_cannot_operate_someone_elses_notification(): void
    {
        $adminA = $this->adminLsp(['email' => 'admin.a@example.test']);
        $adminB = $this->adminLsp(['email' => 'admin.b@example.test']);
        $data = $this->registration();
        $template = WhatsAppMessageTemplate::query()->firstOrFail();

        $service = app(WhatsAppNotificationService::class);
        $log = $service->prepare($adminA, $data['registration'], $template);

        $this->actingAs($adminB)->get(route('whatsapp.logs.show', $log))->assertOk();

        $this->actingAs($adminB)
            ->put(route('whatsapp.logs.update', $log), ['message' => 'Diubah orang lain'])
            ->assertForbidden();

        $this->actingAs($adminB)
            ->post(route('whatsapp.logs.open', $log))
            ->assertForbidden();

        $this->actingAs($adminB)
            ->post(route('whatsapp.logs.confirm', $log), ['confirmed' => '1'])
            ->assertForbidden();

        $this->actingAs($adminB)
            ->post(route('whatsapp.logs.cancel', $log))
            ->assertForbidden();

        $log->refresh();
        $this->assertSame('prepared', $log->status->value);
    }
}
