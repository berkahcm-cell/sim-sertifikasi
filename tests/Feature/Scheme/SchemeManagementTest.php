<?php

namespace Tests\Feature\Scheme;

use App\Enums\SchemeStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorScheme;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchemeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_guest_and_unauthorized_roles_cannot_access_scheme_management(): void
    {
        $this->get(route('schemes.index'))->assertRedirect(route('login'));

        $plain = User::factory()->create();

        $this->actingAs($plain)->get(route('schemes.index'))->assertForbidden();
        $this->actingAs($plain)->get(route('schemes.create'))->assertForbidden();

        $scheme = Scheme::factory()->create();

        foreach ([UserRole::AdminMitra, UserRole::AdminTuk] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get(route('schemes.index'))->assertForbidden();
            $this->actingAs($user)->get(route('schemes.show', $scheme))->assertForbidden();
        }

        $asesi = $this->userWithRole(UserRole::Asesi);

        $this->actingAs($asesi)->get(route('schemes.create'))->assertForbidden();
        $this->actingAs($asesi)->post(route('schemes.store'), $this->schemePayload())->assertForbidden();
    }

    public function test_admin_lsp_can_create_and_update_scheme_with_audit_trail(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $this->actingAs($admin)
            ->post(route('schemes.store'), $this->schemePayload([
                'code' => 'skm-uji-001',
                'name' => 'Skema Uji Sprint Sembilan',
                'version' => '1.0',
            ]))
            ->assertSessionHasNoErrors();

        $scheme = Scheme::query()->firstOrFail();
        $this->assertSame('SKM-UJI-001', $scheme->code);
        $this->assertSame(SchemeStatus::Draft, $scheme->status);
        $this->assertFalse($scheme->is_active);
        $this->assertNull($scheme->published_at);
        $this->assertSame('1.0', $scheme->version);

        $version = $scheme->versions()->firstOrFail();
        $this->assertSame('1.0', $version->version);
        $this->assertTrue($version->is_current);
        $this->assertSame('Skema Uji Sprint Sembilan', $version->name);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'scheme.created',
            'entity_id' => $scheme->id,
            'entity_type' => $scheme->getMorphClass(),
        ]);

        $this->actingAs($admin)
            ->put(route('schemes.update', $scheme), $this->schemePayload([
                'code' => 'SKM-UJI-001',
                'name' => 'Skema Uji Sprint Sembilan Diperbarui',
                'description' => 'Deskripsi diperbarui.',
            ]))
            ->assertRedirect(route('schemes.show', $scheme));

        $scheme->refresh();
        $this->assertSame('Skema Uji Sprint Sembilan Diperbarui', $scheme->name);
        $this->assertSame('Deskripsi diperbarui.', $scheme->description);
        $this->assertSame(SchemeStatus::Draft, $scheme->status);

        $version->refresh();
        $this->assertSame('Skema Uji Sprint Sembilan Diperbarui', $version->name);

        $log = AuditLog::query()->where('action', 'scheme.updated')->latest('id')->firstOrFail();
        $this->assertSame('Skema Uji Sprint Sembilan', $log->old_values['name']);
        $this->assertSame('Skema Uji Sprint Sembilan Diperbarui', $log->new_values['name']);
    }

    public function test_scheme_required_fields_code_uniqueness_and_dates_are_validated(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        Scheme::factory()->create(['code' => 'SKM-DUP-001']);

        $this->actingAs($admin)
            ->post(route('schemes.store'), $this->schemePayload([
                'code' => '',
                'name' => '',
            ]))
            ->assertSessionHasErrors(['code', 'name']);

        $this->actingAs($admin)
            ->post(route('schemes.store'), $this->schemePayload(['code' => 'skm-dup-001']))
            ->assertSessionHasErrors('code');

        $this->actingAs($admin)
            ->post(route('schemes.store'), $this->schemePayload([
                'code' => 'SKM-DATE-001',
                'effective_from' => '2027-12-31',
                'effective_until' => '2027-01-01',
            ]))
            ->assertSessionHasErrors('effective_until');

        $this->actingAs($admin)
            ->post(route('schemes.store'), $this->schemePayload([
                'code' => 'SKM-TYPE-001',
                'type' => 'tidak-valid',
            ]))
            ->assertSessionHasErrors('type');

        $this->assertSame(1, Scheme::query()->count());
    }

    public function test_status_transitions_require_reason_and_are_audited(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $this->actingAs($admin)
            ->post(route('schemes.store'), $this->schemePayload([
                'code' => 'SKM-STATUS-001',
                'name' => 'Skema Transisi',
            ]))
            ->assertSessionHasNoErrors();

        $scheme = Scheme::query()->firstOrFail();
        $this->assertSame(SchemeStatus::Draft, $scheme->status);

        $this->actingAs($admin)
            ->patch(route('schemes.status', $scheme), ['status' => SchemeStatus::Active->value])
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->patch(route('schemes.status', $scheme), ['status' => SchemeStatus::PendingVerification->value])
            ->assertSessionHasNoErrors();

        $scheme->refresh();
        $this->assertSame(SchemeStatus::PendingVerification, $scheme->status);
        $this->assertNotNull($scheme->submitted_at);

        $this->actingAs($admin)
            ->patch(route('schemes.status', $scheme), ['status' => SchemeStatus::Active->value])
            ->assertSessionHasNoErrors();

        $scheme->refresh();
        $this->assertSame(SchemeStatus::Active, $scheme->status);
        $this->assertTrue($scheme->is_active);
        $this->assertNotNull($scheme->verified_at);
        $this->assertNotNull($scheme->published_at);

        $this->actingAs($admin)
            ->patch(route('schemes.status', $scheme), ['status' => SchemeStatus::Suspended->value])
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin)
            ->patch(route('schemes.status', $scheme), [
                'status' => SchemeStatus::Suspended->value,
                'reason' => 'Evaluasi dokumen resmi.',
            ])
            ->assertSessionHasNoErrors();

        $scheme->refresh();
        $this->assertSame(SchemeStatus::Suspended, $scheme->status);
        $this->assertFalse($scheme->is_active);

        $logs = AuditLog::query()->where('action', 'scheme.status_changed')->orderByDesc('id')->get();
        $this->assertCount(3, $logs);
        $activation = $logs->first(fn (AuditLog $log) => $log->new_values['status'] === SchemeStatus::Active->value);
        $this->assertNotNull($activation);
        $this->assertSame(SchemeStatus::PendingVerification->value, $activation->old_values['status']);
        $this->assertSame(SchemeStatus::Active->value, $activation->new_values['status']);
    }

    public function test_superadmin_can_activate_scheme_directly_from_draft(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $superadmin = $this->userWithRole(UserRole::Superadmin);
        $scheme = Scheme::factory()->draft()->create(['name' => 'Skema Aktivasi Langsung']);

        // Admin LSP tetap harus melalui menunggu_verifikasi.
        $this->actingAs($admin)->get(route('schemes.show', $scheme))->assertOk();
        $this->actingAs($admin)
            ->patch(route('schemes.status', $scheme), ['status' => SchemeStatus::Active->value])
            ->assertSessionHasErrors('status');

        // Superadmin melihat opsi Aktif dan dapat mengaktifkan langsung dari draft.
        $this->actingAs($superadmin)
            ->get(route('schemes.show', $scheme))
            ->assertOk()
            ->assertSee('Aktif');

        $this->actingAs($superadmin)
            ->patch(route('schemes.status', $scheme), ['status' => SchemeStatus::Active->value])
            ->assertSessionHasNoErrors();

        $scheme->refresh();
        $this->assertSame(SchemeStatus::Active, $scheme->status);
        $this->assertTrue($scheme->is_active);
        $this->assertNotNull($scheme->verified_at);
        $this->assertSame($superadmin->id, $scheme->verified_by);
        $this->assertNotNull($scheme->published_at);

        $log = AuditLog::query()
            ->where('action', 'scheme.status_changed')
            ->where('entity_id', $scheme->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(SchemeStatus::Draft->value, $log->old_values['status']);
        $this->assertSame(SchemeStatus::Active->value, $log->new_values['status']);
    }

    public function test_published_scheme_scope_applies_to_asesi_and_assessor_authorization(): void
    {
        $published = Scheme::factory()->create(['name' => 'Skema Publik Aktif']);
        $draft = Scheme::factory()->draft()->create(['name' => 'Skema Draft Internal']);

        $asesi = $this->userWithRole(UserRole::Asesi);

        $this->actingAs($asesi)
            ->get(route('schemes.index'))
            ->assertOk()
            ->assertSee('Skema Publik Aktif')
            ->assertDontSee('Skema Draft Internal');

        $this->actingAs($asesi)->get(route('schemes.show', $published))->assertOk();
        $this->actingAs($asesi)->get(route('schemes.show', $draft))->assertForbidden();

        $asesorUser = $this->userWithRole(UserRole::Asesor);
        $assessor = Assessor::factory()->create(['user_id' => $asesorUser->id]);
        $authorized = Scheme::factory()->create(['name' => 'Skema Otorisasi Asesor']);
        $unauthorized = Scheme::factory()->create(['name' => 'Skema Tanpa Otorisasi']);

        AssessorScheme::create([
            'assessor_id' => $assessor->id,
            'scheme_id' => $authorized->id,
            'assigned_at' => now()->subMonth()->toDateString(),
            'is_active' => true,
        ]);

        AssessorScheme::create([
            'assessor_id' => $assessor->id,
            'scheme_id' => $unauthorized->id,
            'assigned_at' => now()->subYear()->toDateString(),
            'expires_at' => now()->subDay()->toDateString(),
            'is_active' => true,
        ]);

        $this->actingAs($asesorUser)
            ->get(route('schemes.index'))
            ->assertOk()
            ->assertSee('Skema Otorisasi Asesor')
            ->assertDontSee('Skema Tanpa Otorisasi');

        $this->actingAs($asesorUser)->get(route('schemes.show', $authorized))->assertOk();
        $this->actingAs($asesorUser)->get(route('schemes.show', $unauthorized))->assertForbidden();

        $this->actingAs($asesorUser)
            ->put(route('schemes.update', $authorized), $this->schemePayload(['code' => $authorized->code]))
            ->assertForbidden();

        $direktur = $this->userWithRole(UserRole::Direktur);
        $this->actingAs($direktur)->get(route('schemes.index'))->assertOk()->assertSee('Skema Draft Internal');
    }

    public function test_scheme_documents_are_private_validated_and_authorized(): void
    {
        Storage::fake('local');

        $admin = $this->userWithRole(UserRole::AdminLsp);
        $scheme = Scheme::factory()->create();
        $other = Scheme::factory()->create();

        $this->actingAs($admin)
            ->post(route('schemes.documents.store', $scheme), [
                'type' => 'scheme_skema',
                'document' => UploadedFile::fake()->create('skema.pdf', 100, 'application/pdf'),
                'notes' => 'Dokumen skema resmi.',
            ])
            ->assertRedirect(route('schemes.documents.index', $scheme));

        $document = $scheme->documents()->firstOrFail();
        $this->assertTrue($document->is_private);
        $this->assertSame('local', $document->disk);
        Storage::disk('local')->assertExists($document->path);
        $this->assertStringStartsWith("schemes/{$scheme->id}/documents/", $document->path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'scheme.document_uploaded', 'entity_id' => $scheme->id]);

        $this->actingAs($admin)
            ->post(route('schemes.documents.store', $scheme), [
                'type' => 'scheme_pendukung',
                'document' => UploadedFile::fake()->create('malware.exe', 10, 'application/x-msdownload'),
            ])
            ->assertSessionHasErrors('document');

        $this->assertSame(1, $scheme->documents()->count());

        // IDOR: dokumen milik skema lain tidak bisa diunduh lewat skema ini.
        $this->actingAs($admin)
            ->get(route('schemes.documents.download', [$other, $document->id]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('schemes.documents.download', [$scheme, $document->id]))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('schemes.documents.store', $scheme), [
                'type' => 'scheme_skema',
                'document' => UploadedFile::fake()->create('skema-revisi.pdf', 120, 'application/pdf'),
                'replace_document_id' => $document->id,
            ])
            ->assertRedirect(route('schemes.documents.index', $scheme));

        $this->assertDatabaseMissing('file_attachments', ['id' => $document->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'scheme.document_replaced', 'entity_id' => $scheme->id]);

        $replacement = $scheme->documents()->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('schemes.documents.destroy', [$scheme, $replacement->id]))
            ->assertRedirect(route('schemes.documents.index', $scheme));

        $this->assertDatabaseMissing('file_attachments', ['id' => $replacement->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'scheme.document_deleted']);
    }

    public function test_versions_are_preserved_and_new_version_requires_reverification(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $scheme = Scheme::factory()->create([
            'name' => 'Skema Versi Lama',
            'version' => '1.0',
            'status' => SchemeStatus::Active,
        ]);

        $scheme->versions()->create([
            'version' => '1.0',
            'code' => $scheme->code,
            'name' => 'Skema Versi Lama',
            'type' => $scheme->type,
            'description' => $scheme->description,
            'requirements' => $scheme->requirements,
            'effective_from' => $scheme->effective_from,
            'effective_until' => $scheme->effective_until,
            'review_date' => $scheme->review_date,
            'change_reason' => 'Versi awal.',
            'is_current' => true,
            'created_by' => $admin->id,
            'published_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('schemes.versions.store', $scheme), [
                'version' => '1.0',
                'name' => 'Duplikat',
                'reason' => 'Uji duplikasi.',
            ])
            ->assertSessionHasErrors('version');

        $this->actingAs($admin)
            ->post(route('schemes.versions.store', $scheme), [
                'version' => '2.0',
                'name' => 'Skema Versi Baru',
                'type' => $scheme->type,
                'description' => 'Deskripsi versi baru.',
                'requirements' => $scheme->requirements,
                'effective_from' => now()->toDateString(),
                'effective_until' => now()->addYear()->toDateString(),
                'review_date' => null,
                'reason' => 'Perubahan persyaratan resmi.',
            ])
            ->assertRedirect(route('schemes.show', $scheme));

        $scheme->refresh();
        $this->assertSame('2.0', $scheme->version);
        $this->assertSame('Skema Versi Baru', $scheme->name);
        $this->assertSame(SchemeStatus::PendingVerification, $scheme->status);
        $this->assertFalse($scheme->is_active);
        $this->assertNull($scheme->published_at);

        $old = $scheme->versions()->where('version', '1.0')->firstOrFail();
        $this->assertFalse($old->is_current);
        $this->assertNotNull($old->superseded_at);
        $this->assertSame('Skema Versi Lama', $old->name);

        $new = $scheme->versions()->where('version', '2.0')->firstOrFail();
        $this->assertTrue($new->is_current);
        $this->assertSame('Skema Versi Baru', $new->name);
        $this->assertSame('Perubahan persyaratan resmi.', $new->change_reason);

        $this->assertDatabaseHas('audit_logs', ['action' => 'scheme.version_created', 'entity_id' => $scheme->id]);
    }

    public function test_used_scheme_cannot_be_changed_but_can_receive_a_new_version(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $superadmin = $this->userWithRole(UserRole::Superadmin);

        $scheme = Scheme::factory()->create([
            'name' => 'Skema Terpakai',
            'version' => '1.0',
            'status' => SchemeStatus::Active,
        ]);

        Registration::factory()->create(['scheme_id' => $scheme->id]);

        $this->assertTrue($scheme->hasOperationalHistory());

        $this->actingAs($admin)
            ->put(route('schemes.update', $scheme), $this->schemePayload([
                'code' => $scheme->code,
                'name' => 'Upaya Ubah Skema Lama',
            ]))
            ->assertSessionHasErrors('name');

        $this->assertSame('Skema Terpakai', $scheme->fresh()->name);

        $this->actingAs($admin)
            ->post(route('schemes.versions.store', $scheme), [
                'version' => '1.1',
                'name' => 'Skema Terpakai Versi Baru',
                'type' => $scheme->type,
                'description' => $scheme->description,
                'requirements' => $scheme->requirements,
                'effective_from' => now()->toDateString(),
                'effective_until' => now()->addYear()->toDateString(),
                'review_date' => null,
                'reason' => 'Penyesuaian tanpa mengubah rekaman lama.',
            ])
            ->assertRedirect(route('schemes.show', $scheme));

        $scheme->refresh();
        $this->assertSame('1.1', $scheme->version);
        $this->assertSame('Skema Terpakai Versi Baru', $scheme->name);
        $this->assertSame(1, $scheme->registrations()->count());

        $this->actingAs($superadmin)
            ->delete(route('schemes.destroy', $scheme))
            ->assertForbidden();

        $this->assertDatabaseHas('schemes', ['id' => $scheme->id, 'deleted_at' => null]);
    }

    public function test_scheme_with_reference_dependencies_or_history_cannot_be_archived(): void
    {
        $superadmin = $this->userWithRole(UserRole::Superadmin);
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $withUnit = Scheme::factory()->create();
        CompetencyUnit::factory()->create(['scheme_id' => $withUnit->id]);

        $this->assertFalse($superadmin->can('delete', $withUnit));

        $this->actingAs($superadmin)
            ->delete(route('schemes.destroy', $withUnit))
            ->assertForbidden();

        $clean = Scheme::factory()->create();

        $this->assertFalse($admin->can('delete', $clean));

        $this->actingAs($admin)
            ->delete(route('schemes.destroy', $clean))
            ->assertForbidden();

        $this->actingAs($superadmin)
            ->delete(route('schemes.destroy', $clean))
            ->assertRedirect(route('schemes.index'));

        $this->assertSoftDeleted('schemes', ['id' => $clean->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'scheme.archived', 'entity_id' => $clean->id]);
    }

    public function test_scheme_pages_render_for_authorized_administrator(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $scheme = Scheme::factory()->create();

        $this->actingAs($admin)->get(route('schemes.index'))->assertOk()->assertSee($scheme->name);
        $this->actingAs($admin)->get(route('schemes.create'))->assertOk();
        $this->actingAs($admin)->get(route('schemes.show', $scheme))->assertOk()->assertSee($scheme->name);
        $this->actingAs($admin)->get(route('schemes.edit', $scheme))->assertOk();
        $this->actingAs($admin)->get(route('schemes.documents.index', $scheme))->assertOk();
        $this->actingAs($admin)->get(route('schemes.activity', $scheme))->assertOk();
    }

    public function test_regressions_login_dashboard_and_assessor_still_work(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $this->get(route('login'))->assertOk();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('assessors.index'))->assertOk();
        $this->actingAs($admin)->get(route('tuks.index'))->assertOk();
        $this->actingAs($admin)->get(route('mitras.index'))->assertOk();
    }

    private function userWithRole(UserRole $role, array $attributes = []): User
    {
        return User::factory()->withRole($role)->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function schemePayload(array $overrides = []): array
    {
        return array_merge([
            'code' => 'SKM-UJI-'.fake()->unique()->numerify('####'),
            'name' => 'Skema Uji Sprint Sembilan',
            'type' => 'okupasi',
            'description' => 'Deskripsi skema pengujian.',
            'requirements' => 'Persyaratan skema pengujian.',
            'document_number' => 'DOK-UJI-'.fake()->unique()->numerify('####'),
            'version' => '1.0',
            'effective_from' => now()->toDateString(),
            'effective_until' => now()->addYear()->toDateString(),
            'review_date' => now()->addMonths(6)->toDateString(),
            'notes' => 'Catatan pengujian Sprint 09.',
        ], $overrides);
    }
}
