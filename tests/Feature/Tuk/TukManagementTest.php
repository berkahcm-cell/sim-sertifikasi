<?php

namespace Tests\Feature\Tuk;

use App\Enums\DocumentStatus;
use App\Enums\TukFacilityStatus;
use App\Enums\TukStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use Database\Seeders\RbacSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TukManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_guest_and_user_without_permission_cannot_access_tuk_management(): void
    {
        $this->get(route('tuks.index'))->assertRedirect(route('login'));

        $user = User::factory()->create();

        $this->actingAs($user)->get(route('tuks.index'))->assertForbidden();
        $this->actingAs($user)->get(route('tuks.create'))->assertForbidden();
    }

    public function test_tuk_requires_valid_mitra_and_one_mitra_can_only_have_one_tuk(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $mitra = Mitra::factory()->create();

        $this->actingAs($admin)
            ->post(route('tuks.store'), $this->tukPayload(['mitra_id' => $mitra->id]))
            ->assertSessionHasNoErrors();

        $tuk = Tuk::query()->where('mitra_id', $mitra->id)->firstOrFail();
        $this->assertSame($mitra->id, $tuk->mitra_id);
        $this->assertSame($mitra->id, $tuk->mitra->id);
        $this->assertSame(TukStatus::Draft, $tuk->status);
        $this->assertFalse($tuk->is_active);

        // Unique constraint pada PostgreSQL mencegah TUK kedua walaupun
        // pemeriksaan aplikasi dilewati.
        $this->expectException(QueryException::class);
        Tuk::factory()->create(['mitra_id' => $mitra->id, 'code' => 'TUK-BENTROK']);
    }

    public function test_second_tuk_for_same_mitra_is_rejected_by_validation(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $mitra = Mitra::factory()->create();

        Tuk::factory()->create(['mitra_id' => $mitra->id]);

        $this->actingAs($admin)
            ->post(route('tuks.store'), $this->tukPayload(['mitra_id' => $mitra->id]))
            ->assertSessionHasErrors('mitra_id');

        $this->assertSame(1, Tuk::query()->where('mitra_id', $mitra->id)->count());
    }

    public function test_admin_lsp_can_create_update_and_audit_tuk(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $mitra = Mitra::factory()->create();

        $this->actingAs($admin)
            ->post(route('tuks.store'), $this->tukPayload([
                'mitra_id' => $mitra->id,
                'code' => 'tuk-uji-001',
                'name' => 'TUK Uji Pertama',
            ]))
            ->assertSessionHasNoErrors();

        $tuk = Tuk::query()->firstOrFail();
        $this->assertSame('TUK-UJI-001', $tuk->code);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'tuk.created',
            'entity_id' => $tuk->id,
            'entity_type' => $tuk->getMorphClass(),
        ]);

        $this->actingAs($admin)
            ->put(route('tuks.update', $tuk), $this->tukPayload([
                'name' => 'TUK Uji Diperbarui',
                'valid_from' => '2026-01-01',
                'valid_until' => '2027-12-31',
            ]))
            ->assertRedirect(route('tuks.show', $tuk));

        $tuk->refresh();
        $this->assertSame('TUK Uji Diperbarui', $tuk->name);
        $this->assertSame('2027-12-31', $tuk->valid_until->format('Y-m-d'));

        $log = AuditLog::query()->where('action', 'tuk.updated')->latest('id')->firstOrFail();
        $this->assertSame('TUK Uji Pertama', $log->old_values['name']);
        $this->assertSame('TUK Uji Diperbarui', $log->new_values['name']);
    }

    public function test_tuk_date_order_is_validated(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $this->actingAs($admin)
            ->post(route('tuks.store'), $this->tukPayload([
                'mitra_id' => Mitra::factory()->create()->id,
                'valid_from' => '2027-01-01',
                'valid_until' => '2026-01-01',
            ]))
            ->assertSessionHasErrors('valid_until');
    }

    public function test_admin_tuk_can_only_access_own_tuk_and_cannot_change_mitra(): void
    {
        $mitraA = Mitra::factory()->create();
        $mitraB = Mitra::factory()->create();
        $tukA = Tuk::factory()->create(['mitra_id' => $mitraA->id, 'name' => 'TUK Sendiri']);
        $tukB = Tuk::factory()->create(['mitra_id' => $mitraB->id, 'name' => 'TUK Lain']);

        $adminTuk = $this->userWithRole(UserRole::AdminTuk, ['tuk_id' => $tukA->id, 'mitra_id' => $mitraA->id]);

        $this->actingAs($adminTuk)
            ->get(route('tuks.index'))
            ->assertOk()
            ->assertSee('TUK Sendiri')
            ->assertDontSee('TUK Lain');

        $this->actingAs($adminTuk)->get(route('tuks.show', $tukB))->assertForbidden();
        $this->actingAs($adminTuk)->get(route('tuks.edit', $tukB))->assertForbidden();

        $this->actingAs($adminTuk)
            ->put(route('tuks.update', $tukA), $this->tukPayload([
                'name' => 'TUK Sendiri Diubah',
                'mitra_id' => $mitraB->id,
            ]))
            ->assertRedirect(route('tuks.show', $tukA));

        $tukA->refresh();
        $this->assertSame('TUK Sendiri Diubah', $tukA->name);
        $this->assertSame($mitraA->id, $tukA->mitra_id);

        // Admin TUK tidak memiliki tuks.verify sehingga tidak dapat memverifikasi sendiri.
        $this->actingAs($adminTuk)
            ->patch(route('tuks.status', $tukA), ['status' => TukStatus::PendingVerification->value])
            ->assertForbidden();
    }

    public function test_admin_mitra_only_sees_its_own_tuk(): void
    {
        $mitraA = Mitra::factory()->create();
        $mitraB = Mitra::factory()->create();
        $tukA = Tuk::factory()->create(['mitra_id' => $mitraA->id, 'name' => 'TUK Mitra A']);
        $tukB = Tuk::factory()->create(['mitra_id' => $mitraB->id, 'name' => 'TUK Mitra B']);

        $adminMitra = $this->userWithRole(UserRole::AdminMitra, ['mitra_id' => $mitraA->id]);

        $this->actingAs($adminMitra)
            ->get(route('tuks.index'))
            ->assertOk()
            ->assertSee('TUK Mitra A')
            ->assertDontSee('TUK Mitra B');

        $this->actingAs($adminMitra)->get(route('tuks.show', $tukB))->assertForbidden();
        $this->actingAs($adminMitra)->get(route('tuks.facilities.index', $tukB))->assertForbidden();
    }

    public function test_asesor_only_sees_tuk_tied_to_valid_assignment(): void
    {
        $mitraA = Mitra::factory()->create();
        $mitraB = Mitra::factory()->create();
        $tukA = Tuk::factory()->create(['mitra_id' => $mitraA->id, 'name' => 'TUK Penugasan']);
        $tukB = Tuk::factory()->create(['mitra_id' => $mitraB->id, 'name' => 'TUK Tanpa Tugas']);

        $asesorUser = $this->userWithRole(UserRole::Asesor);
        $assessor = Assessor::factory()->create([
            'user_id' => $asesorUser->id,
            'mitra_id' => $mitraA->id,
            'tuk_id' => $tukA->id,
        ]);

        $schedule = AssessmentSchedule::factory()->create(['tuk_id' => $tukA->id]);
        ScheduleAssessor::create([
            'assessment_schedule_id' => $schedule->id,
            'assessor_id' => $assessor->id,
            'role' => 'lead',
        ]);

        $this->actingAs($asesorUser)
            ->get(route('tuks.index'))
            ->assertOk()
            ->assertSee('TUK Penugasan')
            ->assertDontSee('TUK Tanpa Tugas');

        $this->actingAs($asesorUser)->get(route('tuks.show', $tukB))->assertForbidden();
    }

    public function test_asesi_only_sees_tuk_tied_to_own_registration(): void
    {
        $mitraA = Mitra::factory()->create();
        $mitraB = Mitra::factory()->create();
        $tukA = Tuk::factory()->create(['mitra_id' => $mitraA->id, 'name' => 'TUK Pendaftaran Saya']);
        $tukB = Tuk::factory()->create(['mitra_id' => $mitraB->id, 'name' => 'TUK Orang Lain']);

        $asesi = $this->userWithRole(UserRole::Asesi);
        $applicant = Applicant::factory()->create(['user_id' => $asesi->id]);

        Registration::factory()->create([
            'applicant_id' => $applicant->id,
            'mitra_id' => $mitraA->id,
            'tuk_id' => $tukA->id,
        ]);

        $this->actingAs($asesi)
            ->get(route('tuks.index'))
            ->assertOk()
            ->assertSee('TUK Pendaftaran Saya')
            ->assertDontSee('TUK Orang Lain');

        $this->actingAs($asesi)->get(route('tuks.show', $tukB))->assertForbidden();
    }

    public function test_facilities_can_be_managed_by_authorized_user_and_are_scoped_to_tuk(): void
    {
        $mitraA = Mitra::factory()->create();
        $mitraB = Mitra::factory()->create();
        $tukA = Tuk::factory()->create(['mitra_id' => $mitraA->id]);
        $tukB = Tuk::factory()->create(['mitra_id' => $mitraB->id]);
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $this->actingAs($admin)
            ->post(route('tuks.facilities.store', $tukA), [
                'name' => 'Komputer Peserta',
                'category' => 'perangkat_komputer',
                'description' => 'Unit latihan',
                'quantity' => 10,
                'condition' => TukFacilityStatus::Good->value,
                'notes' => 'Terverifikasi',
            ])
            ->assertRedirect(route('tuks.facilities.index', $tukA));

        $facility = $tukA->facilityItems()->firstOrFail();
        $this->assertSame('Komputer Peserta', $facility->name);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'tuk.facility_created',
            'entity_id' => $tukA->id,
        ]);

        // Fasilitas milik TUK A tidak dapat diakses melalui TUK B.
        $this->actingAs($admin)
            ->put(route('tuks.facilities.update', [$tukB, $facility->id]), [
                'name' => 'Bocor',
                'category' => 'perangkat_komputer',
                'condition' => TukFacilityStatus::Good->value,
            ])
            ->assertNotFound();

        $this->actingAs($admin)
            ->put(route('tuks.facilities.update', [$tukA, $facility->id]), [
                'name' => 'Komputer Peserta Diperbarui',
                'category' => 'perangkat_komputer',
                'quantity' => 12,
                'condition' => TukFacilityStatus::MinorDamage->value,
            ])
            ->assertRedirect(route('tuks.facilities.index', $tukA));

        $facility->refresh();
        $this->assertSame('Komputer Peserta Diperbarui', $facility->name);
        $this->assertSame(TukFacilityStatus::MinorDamage, $facility->condition);

        $this->actingAs($admin)
            ->delete(route('tuks.facilities.destroy', [$tukA, $facility->id]))
            ->assertRedirect(route('tuks.facilities.index', $tukA));

        $this->assertDatabaseMissing('tuk_facilities', ['id' => $facility->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'tuk.facility_deleted']);
    }

    public function test_valid_document_is_stored_privately_and_invalid_file_is_rejected(): void
    {
        Storage::fake('local');

        $admin = $this->userWithRole(UserRole::AdminLsp);
        $tuk = Tuk::factory()->create();

        $this->actingAs($admin)
            ->post(route('tuks.documents.store', $tuk), [
                'type' => 'tuk_pengajuan',
                'document' => UploadedFile::fake()->create('pengajuan.pdf', 100, 'application/pdf'),
                'notes' => 'Dokumen pengajuan',
            ])
            ->assertRedirect(route('tuks.documents.index', $tuk));

        $document = $tuk->documents()->firstOrFail();
        $this->assertTrue($document->is_private);
        $this->assertSame('local', $document->disk);
        Storage::disk('local')->assertExists($document->path);
        $this->assertStringStartsWith("tuks/{$tuk->id}/documents/", $document->path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'tuk.document_uploaded', 'entity_id' => $tuk->id]);

        $this->actingAs($admin)
            ->post(route('tuks.documents.store', $tuk), [
                'type' => 'tuk_pendukung',
                'document' => UploadedFile::fake()->create('malware.exe', 10, 'application/x-msdownload'),
            ])
            ->assertSessionHasErrors('document');

        $this->assertSame(1, $tuk->documents()->count());
    }

    public function test_private_document_cannot_be_downloaded_without_authorization(): void
    {
        Storage::fake('local');

        $mitraA = Mitra::factory()->create();
        $mitraB = Mitra::factory()->create();
        $tukA = Tuk::factory()->create(['mitra_id' => $mitraA->id]);
        $tukB = Tuk::factory()->create(['mitra_id' => $mitraB->id]);
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $path = "tuks/{$tukA->id}/documents/privat.pdf";
        Storage::disk('local')->put($path, 'isi rahasia');

        $document = $tukA->documents()->create([
            'category' => 'tuk_pengajuan',
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'privat.pdf',
            'mime_type' => 'application/pdf',
            'size' => 11,
            'is_private' => true,
            'uploaded_by' => $admin->id,
            'metadata' => ['verification_status' => DocumentStatus::Pending->value],
        ]);

        $adminMitra = $this->userWithRole(UserRole::AdminMitra, ['mitra_id' => $mitraB->id]);

        $this->actingAs($adminMitra)
            ->get(route('tuks.documents.download', [$tukB, $document->id]))
            ->assertNotFound();

        $adminTuk = $this->userWithRole(UserRole::AdminTuk, ['tuk_id' => $tukB->id]);

        $this->actingAs($adminTuk)
            ->get(route('tuks.documents.download', [$tukA, $document->id]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('tuks.documents.download', [$tukA, $document->id]))
            ->assertOk();
    }

    public function test_document_can_be_verified_and_deleted_with_audit_trail(): void
    {
        Storage::fake('local');

        $admin = $this->userWithRole(UserRole::AdminLsp);
        $tuk = Tuk::factory()->create();

        $path = "tuks/{$tuk->id}/documents/legalitas.pdf";
        Storage::disk('local')->put($path, 'isi legalitas');

        $document = $tuk->documents()->create([
            'category' => 'tuk_legalitas',
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'legalitas.pdf',
            'mime_type' => 'application/pdf',
            'size' => 15,
            'is_private' => true,
            'uploaded_by' => $admin->id,
            'metadata' => ['verification_status' => DocumentStatus::Pending->value],
        ]);

        $this->actingAs($admin)
            ->patch(route('tuks.documents.verify', [$tuk, $document->id]), [
                'verification_status' => DocumentStatus::Valid->value,
                'verification_notes' => 'Sesuai persyaratan.',
            ])
            ->assertSessionHasNoErrors();

        $document->refresh();
        $this->assertSame(DocumentStatus::Valid->value, $document->metadata['verification_status']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'tuk.document_verified', 'entity_id' => $tuk->id]);

        $this->actingAs($admin)
            ->delete(route('tuks.documents.destroy', [$tuk, $document->id]))
            ->assertRedirect(route('tuks.documents.index', $tuk));

        $this->assertDatabaseMissing('file_attachments', ['id' => $document->id]);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'tuk.document_deleted', 'entity_id' => $tuk->id]);
    }

    public function test_valid_status_transitions_are_applied_and_audited(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $tuk = Tuk::factory()->create(['status' => TukStatus::Draft, 'is_active' => false]);

        $this->actingAs($admin)
            ->patch(route('tuks.status', $tuk), ['status' => TukStatus::PendingVerification->value])
            ->assertSessionHasNoErrors();

        $tuk->refresh();
        $this->assertSame(TukStatus::PendingVerification, $tuk->status);
        $this->assertNotNull($tuk->submitted_at);
        $this->assertFalse($tuk->is_active);

        $this->actingAs($admin)
            ->patch(route('tuks.status', $tuk), ['status' => TukStatus::Active->value])
            ->assertSessionHasNoErrors();

        $tuk->refresh();
        $this->assertSame(TukStatus::Active, $tuk->status);
        $this->assertTrue($tuk->is_active);
        $this->assertNotNull($tuk->verified_at);
        $this->assertSame($admin->id, $tuk->verified_by);

        $logs = AuditLog::query()->where('action', 'tuk.status_changed')->get();
        $this->assertCount(2, $logs);
        $this->assertSame(TukStatus::Draft->value, $logs->first()->old_values['status']);
        $this->assertSame(TukStatus::Active->value, $logs->last()->new_values['status']);
    }

    public function test_invalid_transition_and_missing_reason_are_rejected(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $tuk = Tuk::factory()->create(['status' => TukStatus::Draft, 'is_active' => false]);

        $this->actingAs($admin)
            ->patch(route('tuks.status', $tuk), ['status' => TukStatus::Active->value])
            ->assertSessionHasErrors('status');

        $this->assertSame(TukStatus::Draft, $tuk->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('tuks.status', $tuk), ['status' => TukStatus::PendingVerification->value])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->patch(route('tuks.status', $tuk), ['status' => TukStatus::NeedsRevision->value])
            ->assertSessionHasErrors('reason');

        $this->assertSame(TukStatus::PendingVerification, $tuk->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('tuks.status', $tuk), [
                'status' => TukStatus::NeedsRevision->value,
                'reason' => 'Dokumen legalitas belum lengkap.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(TukStatus::NeedsRevision, $tuk->fresh()->status);
    }

    public function test_status_change_preserves_historical_data(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $tuk = Tuk::factory()->create(['status' => TukStatus::Draft, 'is_active' => false]);
        $facility = $tuk->facilityItems()->create([
            'name' => 'Ruang Asesmen',
            'category' => 'ruang_asesmen',
            'condition' => TukFacilityStatus::Good,
        ]);

        $this->actingAs($admin)
            ->patch(route('tuks.status', $tuk), ['status' => TukStatus::PendingVerification->value])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)
            ->patch(route('tuks.status', $tuk), ['status' => TukStatus::Active->value])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tuk_facilities', ['id' => $facility->id]);
        $this->assertSame(2, $tuk->auditLogs()->where('action', 'tuk.status_changed')->count());
    }

    public function test_tuk_with_operational_history_cannot_be_physically_deleted(): void
    {
        $superadmin = $this->userWithRole(UserRole::Superadmin);
        $tuk = Tuk::factory()->create();
        AssessmentSchedule::factory()->create(['tuk_id' => $tuk->id]);

        $this->assertTrue($tuk->hasOperationalHistory());
        $this->assertFalse($superadmin->can('delete', $tuk));

        $cleanTuk = Tuk::factory()->create();
        $this->assertTrue($superadmin->can('delete', $cleanTuk));
    }

    public function test_tuk_pages_render_for_authorized_administrator(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $tuk = Tuk::factory()->create(['status' => TukStatus::Draft, 'is_active' => false]);

        $this->actingAs($admin)->get(route('tuks.index'))->assertOk();
        $this->actingAs($admin)->get(route('tuks.create'))->assertOk();
        $this->actingAs($admin)->get(route('tuks.show', $tuk))->assertOk()->assertSee($tuk->name);
        $this->actingAs($admin)->get(route('tuks.edit', $tuk))->assertOk();
        $this->actingAs($admin)->get(route('tuks.facilities.index', $tuk))->assertOk();
        $this->actingAs($admin)->get(route('tuks.documents.index', $tuk))->assertOk();
        $this->actingAs($admin)->get(route('tuks.activity', $tuk))->assertOk();
    }

    public function test_regressions_login_dashboard_and_mitra_still_work(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $this->get(route('login'))->assertOk();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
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
    private function tukPayload(array $overrides = []): array
    {
        return array_merge([
            'code' => 'TUK-UJI-'.fake()->unique()->numerify('####'),
            'name' => 'TUK Uji Sprint Tujuh',
            'type' => 'mandiri',
            'address' => 'Jl. Pengujian No. 7',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'postal_code' => '40135',
            'phone' => '0211234567',
            'email' => 'tuk.uji@example.test',
            'contact_person' => 'PIC TUK',
            'contact_position' => 'Pengelola',
            'contact_phone' => '081234567890',
            'contact_email' => 'pic.tuk@example.test',
            'capacity' => 25,
            'valid_from' => '2026-01-01',
            'valid_until' => '2027-12-31',
            'notes' => 'Data pengujian Sprint 07.',
        ], $overrides);
    }
}
