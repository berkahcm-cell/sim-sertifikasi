<?php

namespace Tests\Feature\AssessorAssignment;

use App\Enums\AssessorAssignmentRole;
use App\Enums\AssessorAssignmentStatus;
use App\Enums\AssessorAvailabilityStatus;
use App\Enums\AssessorEligibilityResult;
use App\Enums\AssessorStatus;
use App\Enums\MitraStatus;
use App\Enums\ScheduleStatus;
use App\Enums\TukStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\AssessorAssignment\Models\AssessorAvailability;
use App\Modules\AssessorAssignment\Services\AssessorEligibilityService;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorQualification;
use App\Modules\UserManagement\Models\AssessorScheme;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessorAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_admin_lsp_can_view_assignment_dashboard(): void
    {
        [$admin] = $this->context();

        $this->actingAs($admin)
            ->get(route('assessor-assignments.index'))
            ->assertOk()
            ->assertSee('Penugasan Asesor')
            ->assertSee('Menunggu Respons');
    }

    public function test_eligible_assessor_has_active_status_authority_and_qualification(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $assessor] = $this->assessor($mitra, $tuk, $scheme);
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);

        $report = app(AssessorEligibilityService::class)
            ->evaluate($schedule, $assessor, AssessorAssignmentRole::LeadAssessor);

        $this->assertSame(AssessorEligibilityResult::Eligible, $report->status);
        $this->assertSame([], $report->reasons);
        $this->assertTrue($report->checks['kewenangan_skema']);
    }

    public function test_assessor_without_scheme_authority_is_ineligible(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $assessor] = $this->assessor($mitra, $tuk, $scheme, createAuthority: false);
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);

        $report = app(AssessorEligibilityService::class)->evaluate($schedule, $assessor);

        $this->assertSame(AssessorEligibilityResult::Ineligible, $report->status);
        $this->assertStringContainsString('kewenangan aktif untuk skema', implode(' ', $report->reasons));
    }

    public function test_expired_scheme_authority_is_ineligible(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $assessor] = $this->assessor($mitra, $tuk, $scheme, authorityExpiresAt: now()->subDay()->toDateString());
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);

        $report = app(AssessorEligibilityService::class)->evaluate($schedule, $assessor);

        $this->assertSame(AssessorEligibilityResult::Ineligible, $report->status);
        $this->assertStringContainsString('kedaluwarsa', implode(' ', $report->reasons));
    }

    public function test_missing_qualification_requires_manual_review(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $assessor] = $this->assessor($mitra, $tuk, $scheme, createQualification: false);
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);

        $report = app(AssessorEligibilityService::class)->evaluate($schedule, $assessor);

        $this->assertSame(AssessorEligibilityResult::NeedsReview, $report->status);
        $this->assertStringContainsString('kualifikasi', mb_strtolower(implode(' ', $report->reasons)));
    }

    public function test_overlapping_assessor_schedule_is_detected(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $assessor] = $this->assessor($mitra, $tuk, $scheme);
        $first = $this->schedule($admin, $mitra, $tuk, $scheme, ['start_time' => '08:00:00', 'end_time' => '12:00:00']);
        $second = $this->schedule($admin, $mitra, $tuk, $scheme, ['start_time' => '11:00:00', 'end_time' => '14:00:00']);

        $this->assignment($first, $assessor, AssessorAssignmentStatus::Confirmed, AssessorAssignmentRole::LeadAssessor);

        $report = app(AssessorEligibilityService::class)->evaluate($second, $assessor);

        $this->assertSame(AssessorEligibilityResult::Ineligible, $report->status);
        $this->assertStringContainsString('bertumpang tindih', implode(' ', $report->reasons));
    }

    public function test_non_overlapping_assessor_schedule_is_allowed(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $assessor] = $this->assessor($mitra, $tuk, $scheme);
        $first = $this->schedule($admin, $mitra, $tuk, $scheme, ['start_time' => '06:00:00', 'end_time' => '08:00:00']);
        $second = $this->schedule($admin, $mitra, $tuk, $scheme, ['start_time' => '08:00:00', 'end_time' => '12:00:00']);

        $this->assignment($first, $assessor, AssessorAssignmentStatus::Confirmed);

        $report = app(AssessorEligibilityService::class)->evaluate($second, $assessor);

        $this->assertSame(AssessorEligibilityResult::Eligible, $report->status);
    }

    public function test_assessor_availability_block_is_detected(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $assessor] = $this->assessor($mitra, $tuk, $scheme);
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);

        AssessorAvailability::create([
            'assessor_id' => $assessor->id,
            'availability_date' => $schedule->assessment_date->toDateString(),
            'start_time' => '07:00:00',
            'end_time' => '10:00:00',
            'status' => AssessorAvailabilityStatus::Leave,
            'notes' => 'Cuti tahunan.',
        ]);

        $report = app(AssessorEligibilityService::class)->evaluate($schedule, $assessor);

        $this->assertSame(AssessorEligibilityResult::Ineligible, $report->status);
        $this->assertStringContainsString('tidak tersedia', implode(' ', $report->reasons));
    }

    public function test_admin_can_offer_assignment_and_notify_assessor(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [$assessorUser, $assessor] = $this->assessor($mitra, $tuk, $scheme);
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);

        $this->actingAs($admin)
            ->post(route('assessor-assignments.store', $schedule), [
                'assessor_id' => $assessor->id,
                'role' => AssessorAssignmentRole::LeadAssessor->value,
                'notes' => 'Asesor utama yang diusulkan.',
            ])
            ->assertRedirect(route('assessor-assignments.show', $schedule))
            ->assertSessionHasNoErrors();

        $assignment = ScheduleAssessor::query()->firstOrFail();

        $this->assertSame(AssessorAssignmentStatus::Offered, $assignment->status);
        $this->assertSame(AssessorAssignmentRole::LeadAssessor, $assignment->role);
        $this->assertMatchesRegularExpression('/^TGS-\d{8}-\d{4}$/', $assignment->assignment_number);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $assessorUser->id,
            'type' => 'assessor_assignment.offered',
            'notifiable_id' => $assignment->id,
        ]);
    }

    public function test_duplicate_active_assignment_is_rejected(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $assessor] = $this->assessor($mitra, $tuk, $scheme);
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);

        $this->assignment($schedule, $assessor, AssessorAssignmentStatus::Offered);

        $this->actingAs($admin)
            ->post(route('assessor-assignments.store', $schedule), [
                'assessor_id' => $assessor->id,
                'role' => AssessorAssignmentRole::MemberAssessor->value,
            ])
            ->assertSessionHasErrors('assessor_id');

        $this->assertDatabaseCount('schedule_assessors', 1);
    }

    public function test_only_one_active_lead_assessor_is_allowed(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $lead] = $this->assessor($mitra, $tuk, $scheme);
        [, $second] = $this->assessor($mitra, $tuk, $scheme);
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);

        $this->assignment($schedule, $lead, AssessorAssignmentStatus::Offered, AssessorAssignmentRole::LeadAssessor);

        $this->actingAs($admin)
            ->post(route('assessor-assignments.store', $schedule), [
                'assessor_id' => $second->id,
                'role' => AssessorAssignmentRole::LeadAssessor->value,
            ])
            ->assertSessionHasErrors('assessor_id');

        $this->assertSame(1, ScheduleAssessor::query()->where('role', AssessorAssignmentRole::LeadAssessor->value)->count());
    }

    public function test_assessor_can_accept_own_assignment(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [$assessorUser, $assessor] = $this->assessor($mitra, $tuk, $scheme);
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);
        $assignment = $this->assignment($schedule, $assessor, AssessorAssignmentStatus::Offered);

        $this->actingAs($assessorUser)
            ->post(route('assessor-assignments.my.accept', $assignment))
            ->assertRedirect(route('assessor-assignments.my.show', $assignment))
            ->assertSessionHasNoErrors();

        $assignment->refresh();

        $this->assertSame(AssessorAssignmentStatus::Accepted, $assignment->status);
        $this->assertNotNull($assignment->responded_at);
        $this->assertNotNull($assignment->accepted_at);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'type' => 'assessor_assignment.accepted',
        ]);
    }

    public function test_assessor_must_provide_reason_to_reject_assignment(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [$assessorUser, $assessor] = $this->assessor($mitra, $tuk, $scheme);
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);
        $assignment = $this->assignment($schedule, $assessor, AssessorAssignmentStatus::Offered);

        $this->actingAs($assessorUser)
            ->post(route('assessor-assignments.my.reject', $assignment), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame(AssessorAssignmentStatus::Offered, $assignment->refresh()->status);

        $this->actingAs($assessorUser)
            ->post(route('assessor-assignments.my.reject', $assignment), ['rejection_reason' => 'Bentrok dengan tugas lain.'])
            ->assertSessionHasNoErrors();

        $assignment->refresh();

        $this->assertSame(AssessorAssignmentStatus::Rejected, $assignment->status);
        $this->assertSame('Bentrok dengan tugas lain.', $assignment->rejection_reason);
        $this->assertNotNull($assignment->rejected_at);
    }

    public function test_assessor_cannot_respond_to_another_assessor_assignment(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $assessor] = $this->assessor($mitra, $tuk, $scheme);
        [$otherUser] = $this->assessor($mitra, $tuk, $scheme);
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);
        $assignment = $this->assignment($schedule, $assessor, AssessorAssignmentStatus::Offered);

        $this->actingAs($otherUser)
            ->post(route('assessor-assignments.my.accept', $assignment))
            ->assertForbidden();

        $this->assertSame(AssessorAssignmentStatus::Offered, $assignment->refresh()->status);
    }

    public function test_admin_can_confirm_accepted_assignment(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $assessor] = $this->assessor($mitra, $tuk, $scheme);
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);
        $assignment = $this->assignment($schedule, $assessor, AssessorAssignmentStatus::Accepted, AssessorAssignmentRole::LeadAssessor);

        $this->actingAs($admin)
            ->post(route('assessor-assignments.confirm', $assignment))
            ->assertSessionHasNoErrors();

        $assignment->refresh();

        $this->assertSame(AssessorAssignmentStatus::Confirmed, $assignment->status);
        $this->assertNotNull($assignment->confirmed_at);
        $this->assertDatabaseHas('assessor_assignment_histories', [
            'assignment_id' => $assignment->id,
            'action' => 'confirmed',
        ]);
    }

    public function test_replacing_assignment_keeps_old_record_and_history(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $oldAssessor] = $this->assessor($mitra, $tuk, $scheme);
        [, $newAssessor] = $this->assessor($mitra, $tuk, $scheme);
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);
        $old = $this->assignment($schedule, $oldAssessor, AssessorAssignmentStatus::Confirmed, AssessorAssignmentRole::LeadAssessor);

        $response = $this->actingAs($admin)
            ->post(route('assessor-assignments.replace', $old), [
                'assessor_id' => $newAssessor->id,
                'role' => AssessorAssignmentRole::LeadAssessor->value,
                'reason' => 'Asesor lama berhalangan.',
            ]);
        $response->assertSessionHasNoErrors();

        $old->refresh();
        $new = ScheduleAssessor::query()->where('assessor_id', $newAssessor->id)->firstOrFail();

        $this->assertSame(AssessorAssignmentStatus::Replaced, $old->status);
        $this->assertSame('Asesor lama berhalangan.', $old->replacement_reason);
        $this->assertSame($new->id, $old->replaced_by_assignment_id);
        $this->assertSame(AssessorAssignmentStatus::Offered, $new->status);
        $this->assertDatabaseHas('assessor_assignment_histories', [
            'assignment_id' => $old->id,
            'action' => 'replaced',
        ]);
        $this->assertSame(2, ScheduleAssessor::query()->count());
    }

    public function test_cancelled_assignment_frees_assessor_slot(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $assessor] = $this->assessor($mitra, $tuk, $scheme);
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);
        $assignment = $this->assignment($schedule, $assessor, AssessorAssignmentStatus::Offered);

        $this->actingAs($admin)
            ->post(route('assessor-assignments.cancel', $assignment), ['reason' => 'Jadwal asesor berubah.'])
            ->assertSessionHasNoErrors();

        $this->assertSame(AssessorAssignmentStatus::Cancelled, $assignment->refresh()->status);

        $this->actingAs($admin)
            ->post(route('assessor-assignments.store', $schedule), [
                'assessor_id' => $assessor->id,
                'role' => AssessorAssignmentRole::MemberAssessor->value,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, ScheduleAssessor::query()->count());
    }

    public function test_schedule_cannot_start_without_confirmed_lead_assessor(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);

        $this->actingAs($admin)
            ->post(route('assessment-schedules.start', $schedule))
            ->assertSessionHasErrors('assignments');

        $this->assertSame(ScheduleStatus::Confirmed, $schedule->refresh()->status);
    }

    public function test_schedule_can_start_after_lead_assessor_is_confirmed(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $assessor] = $this->assessor($mitra, $tuk, $scheme);
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);
        $this->assignment($schedule, $assessor, AssessorAssignmentStatus::Confirmed, AssessorAssignmentRole::LeadAssessor);

        $this->actingAs($admin)
            ->post(route('assessment-schedules.start', $schedule))
            ->assertSessionHasNoErrors();

        $this->assertSame(ScheduleStatus::InProgress, $schedule->refresh()->status);
    }

    public function test_assignment_requirement_can_raise_minimum_assessor_count(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $assessor] = $this->assessor($mitra, $tuk, $scheme);
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);
        $this->assignment($schedule, $assessor, AssessorAssignmentStatus::Confirmed, AssessorAssignmentRole::LeadAssessor);

        $this->actingAs($admin)
            ->post(route('assessor-assignments.requirements.update', $schedule), [
                'minimum_assessor_count' => 2,
                'required_lead_assessor' => 1,
                'notes' => 'SOP skema membutuhkan dua asesor.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('assignment_requirements', [
            'assessment_schedule_id' => $schedule->id,
            'minimum_assessor_count' => 2,
            'required_lead_assessor' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('assessment-schedules.start', $schedule))
            ->assertSessionHasErrors('assignments');
    }

    public function test_permission_matrix_separates_admin_and_assessor_actions(): void
    {
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        $direktur = User::factory()->withRole(UserRole::Direktur)->create();
        $asesor = User::factory()->withRole(UserRole::Asesor)->create();
        $asesi = User::factory()->withRole(UserRole::Asesi)->create();

        $this->assertTrue($admin->can('assessor-assignment.create'));
        $this->assertTrue($admin->can('assessor-assignment.replace'));

        $this->assertTrue($direktur->can('assessor-assignment.view'));
        $this->assertFalse($direktur->can('assessor-assignment.create'));

        $this->assertTrue($asesor->can('assessor-assignment.view-own'));
        $this->assertTrue($asesor->can('assessor-assignment.respond-own'));
        $this->assertFalse($asesor->can('assessor-assignment.view'));

        $this->assertFalse($asesi->can('assessor-assignment.view-own'));
        $this->actingAs($asesi)->get(route('assessor-assignments.my.index'))->assertForbidden();
    }

    public function test_admin_can_record_assessor_availability(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $assessor] = $this->assessor($mitra, $tuk, $scheme);

        $this->actingAs($admin)
            ->post(route('assessor-assignments.availability.store'), [
                'assessor_id' => $assessor->id,
                'availability_date' => now()->addDays(10)->toDateString(),
                'start_time' => '08:00',
                'end_time' => '12:00',
                'status' => AssessorAvailabilityStatus::Blocked->value,
                'notes' => 'Tugas luar kota.',
            ])
            ->assertRedirect(route('assessor-assignments.availability'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('assessor_availability', [
            'assessor_id' => $assessor->id,
            'status' => AssessorAvailabilityStatus::Blocked->value,
        ]);
    }

    public function test_inactive_assessor_cannot_be_offered_assignment(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, $assessor] = $this->assessor($mitra, $tuk, $scheme);
        $assessor->forceFill(['status' => AssessorStatus::Inactive, 'is_active' => false])->save();
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);

        $this->actingAs($admin)
            ->post(route('assessor-assignments.store', $schedule), [
                'assessor_id' => $assessor->id,
                'role' => AssessorAssignmentRole::MemberAssessor->value,
            ])
            ->assertSessionHasErrors('assessor_id');

        $this->assertDatabaseCount('schedule_assessors', 0);
    }

    public function test_admin_mitra_cannot_view_other_mitra_schedule_assignment(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);
        $otherMitra = Mitra::factory()->create(['status' => MitraStatus::Active, 'is_active' => true]);
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $otherMitra->id]);

        $this->actingAs($adminMitra)
            ->get(route('assessor-assignments.show', $schedule))
            ->assertForbidden();
    }

    public function test_admin_tuk_cannot_view_other_tuk_schedule_assignment(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        $schedule = $this->schedule($admin, $mitra, $tuk, $scheme);
        $otherMitra = Mitra::factory()->create(['status' => MitraStatus::Active, 'is_active' => true]);
        $otherTuk = Tuk::factory()->create([
            'mitra_id' => $otherMitra->id,
            'status' => TukStatus::Active,
            'is_active' => true,
        ]);
        $adminTuk = User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $otherTuk->id]);

        $this->actingAs($adminTuk)
            ->get(route('assessor-assignments.show', $schedule))
            ->assertForbidden();
    }

    public function test_asesi_cannot_access_assignment_management(): void
    {
        $asesi = User::factory()->withRole(UserRole::Asesi)->create();

        $this->actingAs($asesi)
            ->get(route('assessor-assignments.index'))
            ->assertForbidden();
    }

    /**
     * @return array{0: User, 1: Mitra, 2: Tuk, 3: Scheme}
     */
    private function context(): array
    {
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        $mitra = Mitra::factory()->create(['status' => MitraStatus::Active, 'is_active' => true]);
        $tuk = Tuk::factory()->create([
            'mitra_id' => $mitra->id,
            'status' => TukStatus::Active,
            'is_active' => true,
        ]);
        $scheme = Scheme::factory()->create(['name' => 'Skema Uji Penugasan']);

        return [$admin, $mitra, $tuk, $scheme];
    }

    /**
     * @return array{0: User, 1: Assessor}
     */
    private function assessor(
        Mitra $mitra,
        Tuk $tuk,
        Scheme $scheme,
        bool $createAuthority = true,
        bool $createQualification = true,
        ?string $authorityExpiresAt = null,
    ): array {
        $user = User::factory()->withRole(UserRole::Asesor)->create();

        $assessor = Assessor::factory()->create([
            'user_id' => $user->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'status' => AssessorStatus::Active,
            'is_active' => true,
        ]);

        if ($createAuthority) {
            AssessorScheme::create([
                'assessor_id' => $assessor->id,
                'scheme_id' => $scheme->id,
                'assigned_at' => now()->subMonth()->toDateString(),
                'expires_at' => $authorityExpiresAt ?? now()->addYear()->toDateString(),
                'is_active' => true,
            ]);
        }

        if ($createQualification) {
            AssessorQualification::factory()->create([
                'assessor_id' => $assessor->id,
                'expires_at' => now()->addYear()->toDateString(),
                'is_active' => true,
            ]);
        }

        return [$user, $assessor];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function schedule(User $admin, Mitra $mitra, Tuk $tuk, Scheme $scheme, array $overrides = []): AssessmentSchedule
    {
        return AssessmentSchedule::create([
            'schedule_number' => 'JAD-TGS-'.fake()->unique()->numerify('######'),
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'title' => 'Jadwal Uji Penugasan',
            'assessment_date' => now()->addDays(7)->toDateString(),
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'participant_capacity' => 5,
            'participant_count' => 0,
            'status' => ScheduleStatus::Confirmed,
            'scheme_name_snapshot' => $scheme->name,
            'tuk_name_snapshot' => $tuk->name,
            'created_by' => $admin->id,
            ...$overrides,
        ]);
    }

    private function assignment(
        AssessmentSchedule $schedule,
        Assessor $assessor,
        AssessorAssignmentStatus $status,
        AssessorAssignmentRole $role = AssessorAssignmentRole::MemberAssessor,
    ): ScheduleAssessor {
        return ScheduleAssessor::create([
            'assignment_number' => 'TGS-TEST-'.fake()->unique()->numerify('######'),
            'assessment_schedule_id' => $schedule->id,
            'assessor_id' => $assessor->id,
            'role' => $role,
            'status' => $status,
            'assigned_at' => now(),
            'assigned_by' => $schedule->created_by,
        ]);
    }
}
