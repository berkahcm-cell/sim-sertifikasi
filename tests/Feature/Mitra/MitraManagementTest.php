<?php

namespace Tests\Feature\Mitra;

use App\Enums\DocumentStatus;
use App\Enums\MitraStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\TUKManagement\Models\Tuk;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MitraManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_guest_and_unauthorized_role_cannot_access_mitra_management(): void
    {
        $this->get(route('mitras.index'))->assertRedirect(route('login'));

        $asesi = $this->userWithRole(UserRole::Asesi);

        $this->actingAs($asesi)->get(route('mitras.index'))->assertForbidden();
        $this->actingAs($asesi)->get(route('mitras.create'))->assertForbidden();
    }

    public function test_admin_lsp_can_create_mitra_as_draft(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $response = $this->actingAs($admin)->post(route('mitras.store'), $this->mitraPayload([
            'code' => 'mtr-uji-001',
        ]));

        $mitra = Mitra::query()->firstOrFail();

        $response->assertRedirect(route('mitras.show', $mitra));
        $this->assertSame('MTR-UJI-001', $mitra->code);
        $this->assertSame(MitraStatus::Draft, $mitra->status);
        $this->assertFalse($mitra->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'mitra.created',
            'entity_id' => $mitra->id,
            'entity_type' => $mitra->getMorphClass(),
        ]);
    }

    public function test_mitra_code_must_be_unique(): void
    {
        Mitra::factory()->create(['code' => 'MTR-DUPLIKAT']);
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $this->actingAs($admin)
            ->post(route('mitras.store'), $this->mitraPayload(['code' => 'mtr-duplikat']))
            ->assertSessionHasErrors('code');

        $this->assertSame(1, Mitra::query()->count());
    }

    public function test_mitra_required_fields_and_date_order_are_validated(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $this->actingAs($admin)
            ->post(route('mitras.store'), $this->mitraPayload([
                'name' => '',
                'cooperation_started_at' => '2026-05-10',
                'cooperation_ended_at' => '2026-05-01',
            ]))
            ->assertSessionHasErrors(['name', 'cooperation_ended_at']);

        $this->assertSame(0, Mitra::query()->count());
    }

    public function test_admin_lsp_can_update_mitra_and_change_is_audited(): void
    {
        $mitra = Mitra::factory()->create(['name' => 'Nama Lama', 'code' => 'MTR-UPDATE']);
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $this->actingAs($admin)
            ->put(route('mitras.update', $mitra), $this->mitraPayload([
                'code' => 'MTR-UPDATE',
                'name' => 'Nama Baru',
            ]))
            ->assertRedirect(route('mitras.show', $mitra));

        $this->assertSame('Nama Baru', $mitra->fresh()->name);

        $log = AuditLog::query()
            ->where('action', 'mitra.updated')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('Nama Lama', $log->old_values['name']);
        $this->assertSame('Nama Baru', $log->new_values['name']);
    }

    public function test_admin_mitra_can_only_see_its_own_mitra(): void
    {
        $mitraA = Mitra::factory()->create(['name' => 'Mitra Sendiri']);
        $mitraB = Mitra::factory()->create(['name' => 'Mitra Lain']);
        $admin = $this->userWithRole(UserRole::AdminMitra, ['mitra_id' => $mitraA->id]);

        $this->actingAs($admin)
            ->get(route('mitras.index'))
            ->assertOk()
            ->assertSee('Mitra Sendiri')
            ->assertDontSee('Mitra Lain');

        $this->actingAs($admin)->get(route('mitras.show', $mitraA))->assertOk();
        $this->actingAs($admin)->get(route('mitras.show', $mitraB))->assertForbidden();
        $this->actingAs($admin)->get(route('mitras.edit', $mitraA))->assertForbidden();
        $this->actingAs($admin)->get(route('mitras.documents.index', $mitraB))->assertForbidden();
        $this->actingAs($admin)->get(route('mitras.activity', $mitraB))->assertForbidden();
    }

    public function test_admin_mitra_cannot_create_or_manage_documents_or_admin_users(): void
    {
        $mitra = Mitra::factory()->create();
        $admin = $this->userWithRole(UserRole::AdminMitra, ['mitra_id' => $mitra->id]);
        Storage::fake('local');

        $this->actingAs($admin)
            ->post(route('mitras.store'), $this->mitraPayload())
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('mitras.update', $mitra), $this->mitraPayload([
                'name' => 'Nama Diubah Sendiri',
                'mitra_id' => Mitra::factory()->create()->id,
            ]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('mitras.status', $mitra), ['status' => MitraStatus::Active->value])
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('mitras.documents.index', $mitra))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('mitras.documents.store', $mitra), [
                'type' => 'legalitas',
                'document' => UploadedFile::fake()->create('legal.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('mitras.admin-users.index', $mitra))
            ->assertForbidden();
    }

    public function test_status_transitions_are_controlled_and_reason_is_required(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $mitra = Mitra::factory()->create(['status' => MitraStatus::Draft, 'is_active' => false]);

        $this->actingAs($admin)
            ->patch(route('mitras.status', $mitra), ['status' => MitraStatus::Active->value])
            ->assertSessionHasErrors('status');

        $this->assertSame(MitraStatus::Draft, $mitra->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('mitras.status', $mitra), ['status' => MitraStatus::PendingVerification->value])
            ->assertSessionHasNoErrors();

        $this->assertSame(MitraStatus::PendingVerification, $mitra->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('mitras.status', $mitra), ['status' => MitraStatus::Active->value])
            ->assertSessionHasNoErrors();

        $this->assertSame(MitraStatus::Active, $mitra->fresh()->status);
        $this->assertTrue($mitra->fresh()->is_active);

        $this->actingAs($admin)
            ->patch(route('mitras.status', $mitra), ['status' => MitraStatus::Suspended->value])
            ->assertSessionHasErrors('reason');

        $this->assertSame(MitraStatus::Active, $mitra->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('mitras.status', $mitra), [
                'status' => MitraStatus::Suspended->value,
                'reason' => 'Dokumen kerja sama kedaluwarsa.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(MitraStatus::Suspended, $mitra->fresh()->status);
        $this->assertFalse($mitra->fresh()->is_active);

        $log = AuditLog::query()
            ->where('action', 'mitra.status_changed')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('aktif', $log->old_values['status']);
        $this->assertSame('ditangguhkan', $log->new_values['status']);
        $this->assertSame('Dokumen kerja sama kedaluwarsa.', $log->new_values['reason']);
    }

    public function test_archiving_mitra_preserves_history_and_blocks_physical_delete(): void
    {
        $mitra = Mitra::factory()->create(['status' => MitraStatus::Active]);
        $registration = Registration::factory()->create(['mitra_id' => $mitra->id]);
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $superadmin = $this->userWithRole(UserRole::Superadmin);

        $this->assertFalse($superadmin->can('delete', $mitra));

        $this->actingAs($admin)
            ->patch(route('mitras.status', $mitra), [
                'status' => MitraStatus::Inactive->value,
                'reason' => 'Kerja sama berakhir.',
            ])
            ->assertSessionHasNoErrors();

        $mitra->refresh();

        $this->assertSame(MitraStatus::Inactive, $mitra->status);
        $this->assertNull($mitra->deleted_at);
        $this->assertDatabaseHas('registrations', ['id' => $registration->id, 'mitra_id' => $mitra->id]);
    }

    public function test_mitra_can_have_only_one_tuk(): void
    {
        $mitra = Mitra::factory()->create();
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $this->actingAs($admin)
            ->post(route('mitras.tuk.store', $mitra), [
                'code' => 'TUK-UJI-001',
                'name' => 'TUK Uji Pertama',
                'address' => 'Jl. Uji',
                'city' => 'Bandung',
                'province' => 'Jawa Barat',
                'postal_code' => '40111',
                'phone' => '08123456789',
                'email' => 'tuk.uji@example.test',
                'contact_person' => 'Pengelola TUK',
                'capacity' => 20,
            ])
            ->assertRedirect(route('mitras.show', $mitra));

        $this->assertDatabaseHas('tuks', ['mitra_id' => $mitra->id, 'code' => 'TUK-UJI-001']);

        $this->actingAs($admin)
            ->post(route('mitras.tuk.store', $mitra), [
                'code' => 'TUK-UJI-002',
                'name' => 'TUK Uji Kedua',
            ])
            ->assertSessionHasErrors('tuk');

        $this->assertSame(1, Tuk::query()->where('mitra_id', $mitra->id)->count());
    }

    public function test_admin_lsp_can_provision_admin_mitra_account_with_hashed_password(): void
    {
        $mitra = Mitra::factory()->create();
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $this->actingAs($admin)
            ->post(route('mitras.admin-users.store', $mitra), [
                'name' => 'Admin Mitra Baru',
                'email' => 'admin.mitra.baru@example.test',
                'phone' => '08129876543',
            ])
            ->assertRedirect(route('mitras.admin-users.index', $mitra));

        $user = User::query()->where('email', 'admin.mitra.baru@example.test')->firstOrFail();

        $this->assertSame($mitra->id, $user->mitra_id);
        $this->assertTrue($user->hasRole(UserRole::AdminMitra->value));
        $this->assertNotEmpty($user->password);
        $this->assertFalse(Hash::check('password', $user->password));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'mitra.admin_user_created',
            'entity_id' => $mitra->id,
        ]);
    }

    public function test_admin_mitra_account_must_belong_to_the_mitra_and_can_be_deactivated(): void
    {
        $mitra = Mitra::factory()->create();
        $otherMitra = Mitra::factory()->create();
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $target = $this->userWithRole(UserRole::AdminMitra, ['mitra_id' => $mitra->id]);
        $foreign = $this->userWithRole(UserRole::AdminMitra, ['mitra_id' => $otherMitra->id]);

        $this->actingAs($admin)
            ->patch(route('mitras.admin-users.status', [$mitra, $foreign->id]), ['is_active' => 0])
            ->assertNotFound();

        $this->actingAs($admin)
            ->patch(route('mitras.admin-users.status', [$mitra, $target->id]), ['is_active' => 0])
            ->assertSessionHasNoErrors();

        $this->assertFalse($target->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.deactivated', 'entity_id' => $target->id]);
    }

    public function test_document_is_stored_privately_and_audited(): void
    {
        Storage::fake('local');
        $mitra = Mitra::factory()->create();
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $this->actingAs($admin)
            ->post(route('mitras.documents.store', $mitra), [
                'type' => 'legalitas',
                'document' => UploadedFile::fake()->create('legalitas.pdf', 100, 'application/pdf'),
                'notes' => 'Dokumen asli.',
            ])
            ->assertRedirect(route('mitras.documents.index', $mitra));

        $document = FileAttachment::query()->firstOrFail();

        $this->assertTrue($document->is_private);
        $this->assertSame('local', $document->disk);
        $this->assertSame($mitra->id, $document->attachable_id);
        $this->assertSame($mitra->getMorphClass(), $document->attachable_type);
        $this->assertSame('legalitas', $document->category);
        $this->assertSame('Dokumen asli.', $document->metadata['notes']);
        $this->assertSame(DocumentStatus::Pending->value, $document->metadata['verification_status']);
        Storage::disk('local')->assertExists($document->path);
        $this->assertStringStartsWith("mitras/{$mitra->id}/documents/", $document->path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'mitra.document_uploaded', 'entity_id' => $mitra->id]);
    }

    public function test_document_upload_rejects_invalid_type_and_oversized_file(): void
    {
        Storage::fake('local');
        $mitra = Mitra::factory()->create();
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $this->actingAs($admin)
            ->post(route('mitras.documents.store', $mitra), [
                'type' => 'legalitas',
                'document' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
            ])
            ->assertSessionHasErrors('document');

        $this->actingAs($admin)
            ->post(route('mitras.documents.store', $mitra), [
                'type' => 'legalitas',
                'document' => UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'),
            ])
            ->assertSessionHasErrors('document');

        $this->assertSame(0, FileAttachment::query()->count());
    }

    public function test_private_document_download_is_authorized_and_cross_mitra_is_denied(): void
    {
        Storage::fake('local');
        $mitra = Mitra::factory()->create();
        $otherMitra = Mitra::factory()->create();
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $otherAdmin = $this->userWithRole(UserRole::AdminMitra, ['mitra_id' => $otherMitra->id]);
        $asesi = $this->userWithRole(UserRole::Asesi);

        $path = "mitras/{$mitra->id}/documents/berkas.pdf";
        Storage::disk('local')->put($path, 'isi dokumen');

        $document = $mitra->documents()->create([
            'category' => 'legalitas',
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'berkas.pdf',
            'mime_type' => 'application/pdf',
            'size' => 12,
            'is_private' => true,
            'metadata' => ['verification_status' => 'pending'],
        ]);

        $this->actingAs($admin)
            ->get(route('mitras.documents.download', [$mitra, $document->id]))
            ->assertOk();

        $this->actingAs($otherAdmin)
            ->get(route('mitras.documents.download', [$mitra, $document->id]))
            ->assertForbidden();

        $this->actingAs($asesi)
            ->get(route('mitras.documents.download', [$mitra, $document->id]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('mitras.documents.download', [$otherMitra, $document->id]))
            ->assertNotFound();
    }

    public function test_document_can_be_verified_and_deleted_with_audit_trail(): void
    {
        Storage::fake('local');
        $mitra = Mitra::factory()->create();
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $path = "mitras/{$mitra->id}/documents/berkas.pdf";
        Storage::disk('local')->put($path, 'isi dokumen');

        $document = $mitra->documents()->create([
            'category' => 'mou',
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'berkas.pdf',
            'mime_type' => 'application/pdf',
            'size' => 12,
            'is_private' => true,
            'metadata' => ['verification_status' => 'pending'],
        ]);

        $this->actingAs($admin)
            ->patch(route('mitras.documents.verify', [$mitra, $document->id]), [
                'verification_status' => DocumentStatus::NeedsRevision->value,
                'verification_notes' => 'Halaman tanda tangan belum ada.',
            ])
            ->assertSessionHasNoErrors();

        $document->refresh();
        $this->assertSame(DocumentStatus::NeedsRevision->value, $document->metadata['verification_status']);
        $this->assertSame('Halaman tanda tangan belum ada.', $document->metadata['verification_notes']);

        $this->actingAs($admin)
            ->delete(route('mitras.documents.destroy', [$mitra, $document->id]))
            ->assertRedirect(route('mitras.documents.index', $mitra));

        $this->assertDatabaseMissing('file_attachments', ['id' => $document->id]);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'mitra.document_deleted', 'entity_id' => $mitra->id]);
    }

    public function test_mitra_activity_page_displays_audit_history(): void
    {
        $mitra = Mitra::factory()->create(['status' => MitraStatus::Draft, 'is_active' => false]);
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $this->actingAs($admin)
            ->patch(route('mitras.status', $mitra), ['status' => MitraStatus::PendingVerification->value])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->get(route('mitras.activity', $mitra))
            ->assertOk()
            ->assertSee('mitra.status_changed')
            ->assertSee($mitra->name);
    }

    public function test_mitra_list_supports_search_status_filter_and_pagination(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $draft = Mitra::factory()->create(['name' => 'Mitra Pencarian Khusus', 'status' => MitraStatus::Draft]);
        $active = Mitra::factory()->create(['name' => 'Mitra Aktif Lain', 'status' => MitraStatus::Active]);

        $this->actingAs($admin)
            ->get(route('mitras.index', ['search' => 'Pencarian Khusus']))
            ->assertOk()
            ->assertSee('Mitra Pencarian Khusus')
            ->assertDontSee('Mitra Aktif Lain');

        $this->actingAs($admin)
            ->get(route('mitras.index', ['status' => MitraStatus::Active->value]))
            ->assertOk()
            ->assertSee('Mitra Aktif Lain')
            ->assertDontSee('Mitra Pencarian Khusus');

        $this->assertSame(MitraStatus::Draft, $draft->fresh()->status);
        $this->assertSame(MitraStatus::Active, $active->fresh()->status);
    }

    private function userWithRole(UserRole $role, array $attributes = []): User
    {
        return User::factory()->withRole($role)->create($attributes);
    }

    /**
     * @return array<string, mixed>
     */
    private function mitraPayload(array $overrides = []): array
    {
        return array_merge([
            'code' => 'MTR-UJI-'.fake()->unique()->numerify('####'),
            'name' => 'Mitra Uji Sprint Enam',
            'legal_name' => 'PT Mitra Uji Sprint Enam',
            'institution_type' => 'PT',
            'email' => 'mitra.uji@example.test',
            'phone' => '0211234567',
            'website' => 'https://mitra.example.test',
            'address' => 'Jl. Pengujian No. 6',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'postal_code' => '40135',
            'contact_person' => 'PIC Pengujian',
            'contact_position' => 'Koordinator',
            'contact_phone' => '081234567890',
            'contact_email' => 'pic@example.test',
            'leader_name' => 'Pimpinan Pengujian',
            'leader_position' => 'Direktur',
            'legal_number' => 'AHU-001',
            'legal_date' => '2020-01-01',
            'cooperation_started_at' => '2025-01-01',
            'cooperation_ended_at' => '2027-12-31',
            'notes' => 'Data pengujian.',
        ], $overrides);
    }
}
