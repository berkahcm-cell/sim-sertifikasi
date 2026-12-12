<?php

namespace Tests\Feature\Registration;

use App\Enums\MitraStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TukStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\Registration\Services\RegistrationNumberGenerator;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use Database\Seeders\RbacSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class RegistrationManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_applicant_can_create_registration_draft_without_number(): void
    {
        [$user] = $this->createApplicantUser();
        [$mitra, $tuk] = $this->createActiveMitraTuk();
        $scheme = Scheme::factory()->create();

        $response = $this->actingAs($user)->post(route('registrations.my.store'), [
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'notes' => 'Draf pertama.',
        ]);

        $registration = Registration::query()->firstOrFail();

        $response->assertRedirect(route('registrations.my.show', $registration));
        $this->assertSame(RegistrationStatus::Draft, $registration->status);
        $this->assertNull($registration->registration_number);
        $this->assertSame('self', $registration->source);
        $this->assertSame($user->id, $registration->created_by);
        $this->assertDatabaseHas('registration_status_histories', [
            'registration_id' => $registration->id,
            'to_status' => RegistrationStatus::Draft->value,
        ]);
    }

    public function test_applicant_can_submit_registration_and_receive_unique_number(): void
    {
        [$user] = $this->createApplicantUser();
        [$mitra, $tuk] = $this->createActiveMitraTuk();
        $scheme = Scheme::factory()->create();

        $registration = $this->createDraft($user, $scheme, $mitra, $tuk);

        $this->actingAs($user)
            ->post(route('registrations.my.submit', $registration), ['agreement' => '1'])
            ->assertRedirect(route('registrations.my.show', $registration));

        $registration->refresh();

        $this->assertSame(RegistrationStatus::Submitted, $registration->status);
        $this->assertNotNull($registration->registration_number);
        $this->assertStringStartsWith('REG/KOM/'.now()->format('Y').'/', $registration->registration_number);
        $this->assertNotNull($registration->submitted_at);
        $this->assertDatabaseHas('registration_status_histories', [
            'registration_id' => $registration->id,
            'to_status' => RegistrationStatus::Submitted->value,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'registration.submitted',
            'entity_id' => $registration->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => 'registration.submitted',
        ]);
    }

    public function test_each_submission_receives_a_different_number(): void
    {
        [$user] = $this->createApplicantUser();
        [$mitra, $tuk] = $this->createActiveMitraTuk();
        $scheme = Scheme::factory()->create();

        $first = $this->createDraft($user, $scheme, $mitra, $tuk);
        $second = $this->createDraft($user, $scheme, $mitra, $tuk);

        foreach ([$first, $second] as $registration) {
            $this->actingAs($user)->post(route('registrations.my.submit', $registration), ['agreement' => '1']);
        }

        $numbers = Registration::query()->pluck('registration_number');
        $this->assertCount(2, $numbers);
        $this->assertSame($numbers->count(), $numbers->unique()->count());
    }

    public function test_number_generator_retries_after_unique_constraint_conflict(): void
    {
        [$user] = $this->createApplicantUser();
        [$mitra, $tuk] = $this->createActiveMitraTuk();
        $scheme = Scheme::factory()->create();
        $registration = $this->createDraft($user, $scheme, $mitra, $tuk);

        $existing = Registration::factory()->create([
            'registration_number' => 'REG/KOM/'.now()->format('Y').'/000001',
        ]);

        $generator = Mockery::mock(RegistrationNumberGenerator::class);
        $generator->shouldReceive('generate')
            ->twice()
            ->andReturn($existing->registration_number, 'REG/KOM/'.now()->format('Y').'/000002');
        $this->app->instance(RegistrationNumberGenerator::class, $generator);

        $this->actingAs($user)
            ->post(route('registrations.my.submit', $registration), ['agreement' => '1'])
            ->assertRedirect(route('registrations.my.show', $registration));

        $this->assertSame(
            'REG/KOM/'.now()->format('Y').'/000002',
            $registration->fresh()->registration_number,
        );
    }

    public function test_database_rejects_duplicate_registration_number(): void
    {
        Registration::factory()->create(['registration_number' => 'REG-DUPLIKAT-001']);

        $this->expectException(QueryException::class);

        Registration::factory()->create(['registration_number' => 'REG-DUPLIKAT-001']);
    }

    public function test_inactive_scheme_is_rejected(): void
    {
        [$user] = $this->createApplicantUser();
        [$mitra, $tuk] = $this->createActiveMitraTuk();
        $scheme = Scheme::factory()->draft()->create();

        $this->actingAs($user)->post(route('registrations.my.store'), [
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ])->assertSessionHasErrors('scheme_id');

        $this->assertSame(0, Registration::query()->count());
    }

    public function test_inactive_mitra_is_rejected(): void
    {
        [$user] = $this->createApplicantUser();
        [$mitra, $tuk] = $this->createActiveMitraTuk();
        $mitra->forceFill(['status' => MitraStatus::Inactive, 'is_active' => false])->save();
        $scheme = Scheme::factory()->create();

        $this->actingAs($user)->post(route('registrations.my.store'), [
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ])->assertSessionHasErrors('mitra_id');
    }

    public function test_tuk_must_belong_to_selected_mitra_and_be_active(): void
    {
        [$user] = $this->createApplicantUser();
        [$mitra] = $this->createActiveMitraTuk();
        [$otherMitra, $otherTuk] = $this->createActiveMitraTuk();
        $scheme = Scheme::factory()->create();

        $this->actingAs($user)->post(route('registrations.my.store'), [
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $otherTuk->id,
        ])->assertSessionHasErrors('tuk_id');

        $otherTuk->forceFill(['status' => TukStatus::Inactive, 'is_active' => false])->save();

        $this->actingAs($user)->post(route('registrations.my.store'), [
            'scheme_id' => $scheme->id,
            'mitra_id' => $otherMitra->id,
            'tuk_id' => $otherTuk->id,
        ])->assertSessionHasErrors('tuk_id');
    }

    public function test_submitted_registration_cannot_be_edited_by_applicant(): void
    {
        [$user] = $this->createApplicantUser();
        [$mitra, $tuk] = $this->createActiveMitraTuk();
        $scheme = Scheme::factory()->create();
        $registration = $this->createDraft($user, $scheme, $mitra, $tuk);
        $registration->forceFill(['status' => RegistrationStatus::Submitted, 'submitted_at' => now()])->save();

        $this->actingAs($user)->put(route('registrations.my.update', $registration), [
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'notes' => 'Tidak boleh.',
        ])->assertSessionHasErrors('status');
    }

    public function test_admin_can_review_request_revision_and_verify_registration(): void
    {
        [$user] = $this->createApplicantUser();
        [$mitra, $tuk] = $this->createActiveMitraTuk();
        $scheme = Scheme::factory()->create();
        $registration = Registration::factory()->submitted()->create([
            'applicant_id' => $user->applicant->id,
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ]);
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)->patch(route('registrations.status', $registration), [
            'status' => RegistrationStatus::UnderReview->value,
        ])->assertRedirect(route('registrations.show', $registration));
        $this->assertSame(RegistrationStatus::UnderReview, $registration->fresh()->status);

        $this->actingAs($admin)->patch(route('registrations.status', $registration), [
            'status' => RegistrationStatus::Revision->value,
        ])->assertSessionHasErrors('notes');

        $this->actingAs($admin)->patch(route('registrations.status', $registration), [
            'status' => RegistrationStatus::Revision->value,
            'notes' => 'Perbaiki alamat.',
        ])->assertRedirect();
        $this->assertSame(RegistrationStatus::Revision, $registration->fresh()->status);
        $this->assertSame('Perbaiki alamat.', $registration->fresh()->revision_notes);

        $this->actingAs($user)->post(route('registrations.my.submit', $registration), ['agreement' => '1']);
        $this->assertSame(RegistrationStatus::Submitted, $registration->fresh()->status);

        $this->actingAs($admin)->patch(route('registrations.status', $registration), [
            'status' => RegistrationStatus::Verified->value,
        ])->assertRedirect();

        $registration->refresh();
        $this->assertSame(RegistrationStatus::Verified, $registration->status);
        $this->assertNotNull($registration->verified_at);
        $this->assertSame($admin->id, $registration->verified_by);
        $this->assertDatabaseHas('notifications', ['user_id' => $user->id, 'type' => 'registration.verified']);
    }

    public function test_admin_can_reject_with_reason_and_status_is_final(): void
    {
        [$user] = $this->createApplicantUser();
        [$mitra, $tuk] = $this->createActiveMitraTuk();
        $scheme = Scheme::factory()->create();
        $registration = Registration::factory()->submitted()->create([
            'applicant_id' => $user->applicant->id,
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ]);
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)->patch(route('registrations.status', $registration), [
            'status' => RegistrationStatus::Rejected->value,
        ])->assertSessionHasErrors('notes');

        $this->actingAs($admin)->patch(route('registrations.status', $registration), [
            'status' => RegistrationStatus::Rejected->value,
            'notes' => 'Dokumen tidak sesuai.',
        ])->assertRedirect();

        $this->assertSame(RegistrationStatus::Rejected, $registration->fresh()->status);
        $this->assertSame('Dokumen tidak sesuai.', $registration->fresh()->rejection_reason);

        $this->actingAs($admin)->patch(route('registrations.status', $registration), [
            'status' => RegistrationStatus::Verified->value,
        ])->assertSessionHasErrors('status');
    }

    public function test_applicant_can_withdraw_registration_with_reason(): void
    {
        [$user] = $this->createApplicantUser();
        [$mitra, $tuk] = $this->createActiveMitraTuk();
        $scheme = Scheme::factory()->create();
        $registration = $this->createDraft($user, $scheme, $mitra, $tuk);

        $this->actingAs($user)->post(route('registrations.my.withdraw', $registration), [])
            ->assertSessionHasErrors('reason');

        $this->actingAs($user)->post(route('registrations.my.withdraw', $registration), [
            'reason' => 'Tidak dapat mengikuti jadwal.',
        ])->assertRedirect(route('registrations.my.show', $registration));

        $registration->refresh();
        $this->assertSame(RegistrationStatus::Withdrawn, $registration->status);
        $this->assertNotNull($registration->withdrawn_at);
        $this->assertSame('Tidak dapat mengikuti jadwal.', $registration->withdrawal_reason);
    }

    public function test_applicant_cannot_access_another_applicant_registration(): void
    {
        [$owner] = $this->createApplicantUser();
        [$intruder] = $this->createApplicantUser();
        [$mitra, $tuk] = $this->createActiveMitraTuk();
        $scheme = Scheme::factory()->create();
        $registration = $this->createDraft($owner, $scheme, $mitra, $tuk);

        $this->actingAs($intruder)
            ->get(route('registrations.my.show', $registration))
            ->assertForbidden();
        $this->actingAs($intruder)
            ->get(route('registrations.my.proof', $registration))
            ->assertForbidden();
    }

    public function test_admin_mitra_and_admin_tuk_are_scoped_to_their_own_registrations(): void
    {
        [$mitraA, $tukA] = $this->createActiveMitraTuk();
        [$mitraB, $tukB] = $this->createActiveMitraTuk();
        $scheme = Scheme::factory()->create();
        $registrationA = Registration::factory()->submitted()->create([
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitraA->id,
            'tuk_id' => $tukA->id,
        ]);
        $registrationB = Registration::factory()->submitted()->create([
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitraB->id,
            'tuk_id' => $tukB->id,
        ]);

        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $mitraA->id]);
        $this->actingAs($adminMitra)->get(route('registrations.index'))
            ->assertOk()
            ->assertSee($registrationA->registration_number)
            ->assertDontSee($registrationB->registration_number);
        $this->actingAs($adminMitra)->get(route('registrations.show', $registrationB))->assertForbidden();

        $adminTuk = User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $tukA->id]);
        $this->actingAs($adminTuk)->get(route('registrations.index'))
            ->assertOk()
            ->assertSee($registrationA->registration_number)
            ->assertDontSee($registrationB->registration_number);
        $this->actingAs($adminTuk)->get(route('registrations.show', $registrationB))->assertForbidden();
    }

    public function test_admin_lsp_sees_registrations_across_mitra(): void
    {
        [$mitraA, $tukA] = $this->createActiveMitraTuk();
        [$mitraB, $tukB] = $this->createActiveMitraTuk();
        $scheme = Scheme::factory()->create();
        $registrationA = Registration::factory()->submitted()->create([
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitraA->id,
            'tuk_id' => $tukA->id,
        ]);
        $registrationB = Registration::factory()->submitted()->create([
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitraB->id,
            'tuk_id' => $tukB->id,
        ]);

        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)->get(route('registrations.index'))
            ->assertOk()
            ->assertSee($registrationA->registration_number)
            ->assertSee($registrationB->registration_number);
    }

    public function test_role_permissions_are_enforced_in_backend(): void
    {
        [$mitra, $tuk] = $this->createActiveMitraTuk();
        $scheme = Scheme::factory()->create();
        $registration = Registration::factory()->submitted()->create([
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ]);

        $asesor = User::factory()->withRole(UserRole::Asesor)->create();
        $direktur = User::factory()->withRole(UserRole::Direktur)->create();
        $adminTuk = User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $tuk->id]);

        $this->actingAs($asesor)->patch(route('registrations.status', $registration), [
            'status' => RegistrationStatus::Verified->value,
        ])->assertForbidden();

        $this->actingAs($adminTuk)->patch(route('registrations.status', $registration), [
            'status' => RegistrationStatus::Verified->value,
        ])->assertForbidden();

        $this->actingAs($direktur)->get(route('registrations.index'))->assertOk();
        $this->actingAs($direktur)->get(route('registrations.my.create'))->assertForbidden();
    }

    public function test_admin_index_filters_by_status_and_search(): void
    {
        [$mitra, $tuk] = $this->createActiveMitraTuk();
        $scheme = Scheme::factory()->create();
        $draft = Registration::factory()->create([
            'registration_number' => 'REG-FILTER-DRAFT',
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'status' => RegistrationStatus::Draft,
        ]);
        $verified = Registration::factory()->verified()->create([
            'registration_number' => 'REG-FILTER-VERIFIED',
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ]);
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)
            ->get(route('registrations.index', ['status' => RegistrationStatus::Verified->value]))
            ->assertOk()
            ->assertSee($verified->registration_number)
            ->assertDontSee($draft->registration_number);

        $this->actingAs($admin)
            ->get(route('registrations.index', ['search' => 'FILTER-DRAFT']))
            ->assertOk()
            ->assertSee($draft->registration_number)
            ->assertDontSee($verified->registration_number);
    }

    public function test_applicant_dashboard_and_proof_show_registration_data(): void
    {
        [$user] = $this->createApplicantUser();
        [$mitra, $tuk] = $this->createActiveMitraTuk();
        $scheme = Scheme::factory()->create();
        $registration = Registration::factory()->submitted()->create([
            'applicant_id' => $user->applicant->id,
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ]);

        $this->actingAs($user)->get(route('dashboard.asesi'))
            ->assertOk()
            ->assertSee('Profil Asesi')
            ->assertSee('Total Pendaftaran');

        $this->actingAs($user)->get(route('registrations.my.proof', $registration))
            ->assertOk()
            ->assertSee($registration->registration_number)
            ->assertSee($scheme->name);
    }

    /**
     * @return array{0: User, 1: Applicant}
     */
    private function createApplicantUser(): array
    {
        $user = User::factory()->withRole(UserRole::Asesi)->create();
        $applicant = Applicant::factory()->create(['user_id' => $user->id]);

        return [$user, $applicant];
    }

    /**
     * @return array{0: Mitra, 1: Tuk}
     */
    private function createActiveMitraTuk(): array
    {
        $mitra = Mitra::factory()->create([
            'status' => MitraStatus::Active,
            'is_active' => true,
        ]);
        $tuk = Tuk::factory()->create([
            'mitra_id' => $mitra->id,
            'status' => TukStatus::Active,
            'is_active' => true,
        ]);

        return [$mitra, $tuk];
    }

    private function createDraft(User $user, Scheme $scheme, Mitra $mitra, Tuk $tuk): Registration
    {
        $this->actingAs($user)->post(route('registrations.my.store'), [
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ]);

        return Registration::query()->latest('id')->firstOrFail();
    }
}
