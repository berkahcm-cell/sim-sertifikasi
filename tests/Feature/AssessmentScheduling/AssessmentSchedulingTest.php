<?php

namespace Tests\Feature\AssessmentScheduling;

use App\Enums\Apl02Status;
use App\Enums\FormStatus;
use App\Enums\MitraStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ScheduleApplicantStatus;
use App\Enums\ScheduleStatus;
use App\Enums\TukStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\AssessmentScheduling\Services\ScheduleNotificationService;
use App\Modules\Notification\Models\Notification;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentSchedulingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_admin_lsp_can_create_assessment_schedule(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();

        $response = $this->actingAs($admin)->post(route('assessment-schedules.store'), $this->scheduleData($mitra, $tuk, $scheme));

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('assessment_schedules', [
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'status' => ScheduleStatus::Draft->value,
            'participant_capacity' => 5,
            'created_by' => $admin->id,
        ]);
    }

    public function test_schedule_number_is_unique_and_generated(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();

        $this->actingAs($admin)->post(route('assessment-schedules.store'), $this->scheduleData($mitra, $tuk, $scheme))->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('assessment-schedules.store'), [
            ...$this->scheduleData($mitra, $tuk, $scheme),
            'start_time' => '13:00',
            'end_time' => '16:00',
        ])->assertSessionHasNoErrors();

        $numbers = AssessmentSchedule::query()->pluck('schedule_number');

        $this->assertCount(2, $numbers);
        $this->assertCount(2, $numbers->unique());
        $this->assertMatchesRegularExpression('/^JAD-\d{8}-\d{4}$/', $numbers->first());
    }

    public function test_tuk_must_belong_to_selected_mitra(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        $otherMitra = Mitra::factory()->create(['status' => MitraStatus::Active, 'is_active' => true]);
        $otherTuk = Tuk::factory()->create(['mitra_id' => $otherMitra->id, 'status' => TukStatus::Active, 'is_active' => true]);

        $this->actingAs($admin)
            ->post(route('assessment-schedules.store'), $this->scheduleData($mitra, $otherTuk, $scheme))
            ->assertSessionHasErrors('schedule');

        $this->assertDatabaseCount('assessment_schedules', 0);
    }

    public function test_schedule_cannot_be_created_in_the_past(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();

        $this->actingAs($admin)
            ->post(route('assessment-schedules.store'), [
                ...$this->scheduleData($mitra, $tuk, $scheme),
                'assessment_date' => now()->subDay()->toDateString(),
            ])
            ->assertSessionHasErrors('assessment_date');

        $this->assertDatabaseCount('assessment_schedules', 0);
    }

    public function test_end_time_must_be_later_than_start_time(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();

        $this->actingAs($admin)
            ->post(route('assessment-schedules.store'), [
                ...$this->scheduleData($mitra, $tuk, $scheme),
                'start_time' => '12:00',
                'end_time' => '10:00',
            ])
            ->assertSessionHasErrors('end_time');

        $this->assertDatabaseCount('assessment_schedules', 0);
    }

    public function test_tuk_time_conflict_is_detected(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        $this->schedule($mitra, $tuk, $scheme, [
            'status' => ScheduleStatus::Open,
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
        ]);

        $this->actingAs($admin)
            ->post(route('assessment-schedules.store'), [
                ...$this->scheduleData($mitra, $tuk, $scheme),
                'start_time' => '11:00',
                'end_time' => '14:00',
            ])
            ->assertSessionHasErrors('schedule');

        $this->assertDatabaseCount('assessment_schedules', 1);
    }

    public function test_non_overlapping_tuk_schedule_is_allowed(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        $this->schedule($mitra, $tuk, $scheme, [
            'status' => ScheduleStatus::Open,
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
        ]);

        $this->actingAs($admin)
            ->post(route('assessment-schedules.store'), [
                ...$this->scheduleData($mitra, $tuk, $scheme),
                'start_time' => '10:00',
                'end_time' => '12:00',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('assessment_schedules', 2);
    }

    public function test_participant_cannot_be_registered_twice_on_same_schedule(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, , , , $registration] = $this->context($mitra, $tuk, $scheme);
        $schedule = $this->schedule($mitra, $tuk, $scheme, ['status' => ScheduleStatus::Open]);

        $this->actingAs($admin)
            ->post(route('assessment-schedules.participants.store', $schedule), ['registration_id' => $registration->id])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->post(route('assessment-schedules.participants.store', $schedule), ['registration_id' => $registration->id])
            ->assertSessionHasErrors('participants');

        $this->assertSame(1, ScheduleApplicant::query()->where('assessment_schedule_id', $schedule->id)->count());
    }

    public function test_participant_cannot_have_two_conflicting_active_schedules(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, , , , $registration] = $this->context($mitra, $tuk, $scheme);
        $first = $this->schedule($mitra, $tuk, $scheme, ['status' => ScheduleStatus::Open]);
        $second = $this->schedule($mitra, $tuk, $scheme, [
            'status' => ScheduleStatus::Open,
            'start_time' => '13:00:00',
            'end_time' => '16:00:00',
        ]);

        $this->actingAs($admin)
            ->post(route('assessment-schedules.participants.store', $first), ['registration_id' => $registration->id])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->post(route('assessment-schedules.participants.store', $second), ['registration_id' => $registration->id])
            ->assertSessionHasErrors('participants');

        $this->assertSame(1, ScheduleApplicant::query()->where('registration_id', $registration->id)->whereIn('status', ['registered', 'confirmed'])->count());
    }

    public function test_registration_without_administrative_verification_cannot_be_scheduled(): void
    {
        [$admin, $mitra, $tuk, $scheme, $registration] = $this->context();
        $registration->forceFill(['status' => RegistrationStatus::Submitted])->save();
        $schedule = $this->schedule($mitra, $tuk, $scheme, ['status' => ScheduleStatus::Open]);

        $this->actingAs($admin)
            ->post(route('assessment-schedules.participants.store', $schedule), ['registration_id' => $registration->id])
            ->assertSessionHasErrors('participants');

        $this->assertDatabaseCount('schedule_applicants', 0);
    }

    public function test_participant_with_different_scheme_cannot_be_added(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        $otherScheme = Scheme::factory()->create();
        [, , , , $otherRegistration] = $this->context($mitra, $tuk, $otherScheme);
        $schedule = $this->schedule($mitra, $tuk, $scheme, ['status' => ScheduleStatus::Open]);

        $this->actingAs($admin)
            ->post(route('assessment-schedules.participants.store', $schedule), ['registration_id' => $otherRegistration->id])
            ->assertSessionHasErrors('participants');

        $this->assertDatabaseCount('schedule_applicants', 0);
    }

    public function test_capacity_cannot_be_exceeded(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, , , , $first] = $this->context($mitra, $tuk, $scheme);
        [, , , , $second] = $this->context($mitra, $tuk, $scheme);
        $schedule = $this->schedule($mitra, $tuk, $scheme, [
            'status' => ScheduleStatus::Open,
            'participant_capacity' => 1,
        ]);

        $this->actingAs($admin)
            ->post(route('assessment-schedules.participants.store', $schedule), ['registration_id' => $first->id])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->post(route('assessment-schedules.participants.store', $schedule), ['registration_id' => $second->id])
            ->assertSessionHasErrors('participants');

        $schedule->refresh();

        $this->assertSame(1, $schedule->participant_count);
        $this->assertSame(ScheduleStatus::Full, $schedule->status);
    }

    public function test_repeated_concurrent_style_additions_do_not_overbook(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        $registrations = [];
        for ($i = 0; $i < 4; $i++) {
            [, , , , $registrations[]] = $this->context($mitra, $tuk, $scheme);
        }

        $schedule = $this->schedule($mitra, $tuk, $scheme, [
            'status' => ScheduleStatus::Open,
            'participant_capacity' => 2,
        ]);

        foreach ($registrations as $registration) {
            $this->actingAs($admin)->post(route('assessment-schedules.participants.store', $schedule), [
                'registration_id' => $registration->id,
            ]);
        }

        $this->assertSame(2, $schedule->fresh()->participant_count);
        $this->assertSame(2, ScheduleApplicant::query()->where('assessment_schedule_id', $schedule->id)->whereIn('status', ['registered', 'confirmed'])->count());
    }

    public function test_schedule_change_is_recorded_in_history(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        $schedule = $this->schedule($mitra, $tuk, $scheme, ['status' => ScheduleStatus::Draft]);

        $this->actingAs($admin)
            ->put(route('assessment-schedules.update', $schedule), [
                ...$this->scheduleData($mitra, $tuk, $scheme),
                'title' => 'Judul Setelah Perubahan',
                'reason' => 'Penyesuaian ruang',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('assessment_schedules', [
            'id' => $schedule->id,
            'title' => 'Judul Setelah Perubahan',
        ]);
        $this->assertDatabaseHas('assessment_schedule_histories', [
            'assessment_schedule_id' => $schedule->id,
            'action' => 'updated',
        ]);
    }

    public function test_cancellation_requires_reason_and_is_recorded(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        $schedule = $this->schedule($mitra, $tuk, $scheme, ['status' => ScheduleStatus::Open]);

        $this->actingAs($admin)
            ->post(route('assessment-schedules.cancel', $schedule), [])
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin)
            ->post(route('assessment-schedules.cancel', $schedule), ['reason' => 'TUK tidak dapat digunakan.'])
            ->assertSessionHasNoErrors();

        $schedule->refresh();

        $this->assertSame(ScheduleStatus::Cancelled, $schedule->status);
        $this->assertSame('TUK tidak dapat digunakan.', $schedule->cancellation_reason);
        $this->assertDatabaseHas('assessment_schedule_histories', [
            'assessment_schedule_id' => $schedule->id,
            'action' => 'cancelled',
        ]);
    }

    public function test_reschedule_creates_new_schedule_and_keeps_history(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        [, , , , $registration] = $this->context($mitra, $tuk, $scheme);
        $schedule = $this->schedule($mitra, $tuk, $scheme, ['status' => ScheduleStatus::Open]);

        $this->actingAs($admin)->post(route('assessment-schedules.participants.store', $schedule), [
            'registration_id' => $registration->id,
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post(route('assessment-schedules.reschedule', $schedule), [
            'assessment_date' => now()->addDays(14)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'participant_capacity' => 5,
            'reason' => 'Perubahan tanggal dari TUK.',
        ])->assertSessionHasNoErrors();

        $schedule->refresh();
        $new = AssessmentSchedule::query()->where('rescheduled_from_id', $schedule->id)->firstOrFail();

        $this->assertSame(ScheduleStatus::Rescheduled, $schedule->status);
        $this->assertSame(now()->addDays(14)->toDateString(), $new->assessment_date->toDateString());
        $this->assertDatabaseHas('schedule_applicants', [
            'assessment_schedule_id' => $schedule->id,
            'registration_id' => $registration->id,
            'status' => ScheduleApplicantStatus::Transferred->value,
        ]);
        $this->assertDatabaseHas('schedule_applicants', [
            'assessment_schedule_id' => $new->id,
            'registration_id' => $registration->id,
            'status' => ScheduleApplicantStatus::Registered->value,
        ]);
    }

    public function test_asesi_only_sees_own_schedules(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        $registrationA = $this->context($mitra, $tuk, $scheme)[4];
        $registrationB = $this->context($mitra, $tuk, $scheme)[4];
        $asesiA = $registrationA->applicant->user;
        $scheduleA = $this->schedule($mitra, $tuk, $scheme, ['status' => ScheduleStatus::Open, 'title' => 'Jadwal Milik A']);
        $scheduleB = $this->schedule($mitra, $tuk, $scheme, [
            'status' => ScheduleStatus::Open,
            'title' => 'Jadwal Milik B',
            'start_time' => '13:00:00',
            'end_time' => '16:00:00',
        ]);

        $this->actingAs($admin)->post(route('assessment-schedules.participants.store', $scheduleA), ['registration_id' => $registrationA->id]);
        $this->actingAs($admin)->post(route('assessment-schedules.participants.store', $scheduleB), ['registration_id' => $registrationB->id]);

        $this->actingAs($asesiA)
            ->get(route('assessment-schedules.my.index'))
            ->assertOk()
            ->assertSee('Jadwal Milik A')
            ->assertDontSee('Jadwal Milik B');

        $this->actingAs($asesiA)
            ->get(route('assessment-schedules.my.show', $scheduleB))
            ->assertNotFound();
    }

    public function test_admin_mitra_cannot_see_other_mitra_schedules(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $mitra->id]);
        $otherMitra = Mitra::factory()->create();
        $otherTuk = Tuk::factory()->create(['mitra_id' => $otherMitra->id]);
        $otherSchedule = $this->schedule($otherMitra, $otherTuk, $scheme, ['status' => ScheduleStatus::Open, 'title' => 'Jadwal Mitra Lain']);

        $this->actingAs($adminMitra)
            ->get(route('assessment-schedules.index'))
            ->assertOk()
            ->assertDontSee('Jadwal Mitra Lain');

        $this->actingAs($adminMitra)
            ->get(route('assessment-schedules.show', $otherSchedule))
            ->assertForbidden();
    }

    public function test_admin_tuk_cannot_manage_other_tuk_schedules(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        $adminTuk = User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $tuk->id]);
        $otherMitra = Mitra::factory()->create();
        $otherTuk = Tuk::factory()->create(['mitra_id' => $otherMitra->id]);
        $otherSchedule = $this->schedule($otherMitra, $otherTuk, $scheme, ['status' => ScheduleStatus::Open]);

        $this->actingAs($adminTuk)
            ->get(route('assessment-schedules.show', $otherSchedule))
            ->assertForbidden();

        $this->actingAs($adminTuk)
            ->post(route('assessment-schedules.participants.store', $otherSchedule), ['registration_id' => 1])
            ->assertForbidden();
    }

    public function test_draft_schedule_is_not_official_for_asesi(): void
    {
        [$admin, $mitra, $tuk, $scheme, $registration] = $this->context();
        $asesi = $registration->applicant->user;
        $schedule = $this->schedule($mitra, $tuk, $scheme, ['status' => ScheduleStatus::Draft, 'title' => 'Jadwal Draf']);

        $this->actingAs($admin)->post(route('assessment-schedules.participants.store', $schedule), [
            'registration_id' => $registration->id,
        ]);

        $this->actingAs($asesi)
            ->get(route('assessment-schedules.my.index'))
            ->assertOk()
            ->assertDontSee('Jadwal Draf');

        $this->actingAs($asesi)
            ->get(route('assessment-schedules.my.show', $schedule))
            ->assertNotFound();
    }

    public function test_notifications_are_not_sent_twice_for_same_event(): void
    {
        [$admin, $mitra, $tuk, $scheme, $registration] = $this->context();
        $schedule = $this->schedule($mitra, $tuk, $scheme, ['status' => ScheduleStatus::Open]);

        $this->actingAs($admin)->post(route('assessment-schedules.participants.store', $schedule), [
            'registration_id' => $registration->id,
        ])->assertSessionHasNoErrors();

        $participant = ScheduleApplicant::query()->where('assessment_schedule_id', $schedule->id)->firstOrFail();
        $notifier = app(ScheduleNotificationService::class);
        $notifier->participantAdded($participant);
        $notifier->participantAdded($participant);

        $this->assertSame(1, Notification::query()
            ->where('user_id', $participant->registration->applicant->user_id)
            ->where('type', 'schedule.participant_added')
            ->count());
    }

    public function test_calendar_endpoint_respects_data_scope(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $mitra->id]);
        $own = $this->schedule($mitra, $tuk, $scheme, ['status' => ScheduleStatus::Open, 'title' => 'Jadwal Sendiri']);

        $otherMitra = Mitra::factory()->create();
        $otherTuk = Tuk::factory()->create(['mitra_id' => $otherMitra->id]);
        $other = $this->schedule($otherMitra, $otherTuk, $scheme, ['status' => ScheduleStatus::Open, 'title' => 'Jadwal Lain']);

        $response = $this->actingAs($adminMitra)->getJson(route('assessment-schedules.calendar.events', [
            'start' => now()->startOfMonth()->toDateString(),
            'end' => now()->endOfMonth()->addMonth()->toDateString(),
        ]));

        $response->assertOk();
        $ids = collect($response->json('events'))->pluck('id');

        $this->assertTrue($ids->contains($own->id));
        $this->assertFalse($ids->contains($other->id));
    }

    public function test_historical_snapshot_remains_consistent_after_master_change(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();

        $this->actingAs($admin)
            ->post(route('assessment-schedules.store'), $this->scheduleData($mitra, $tuk, $scheme))
            ->assertSessionHasNoErrors();

        $schedule = AssessmentSchedule::query()->firstOrFail();

        $scheme->forceFill(['name' => 'Nama Skema Baru Setelah Publikasi'])->save();
        $scheme->refresh();

        $schedule->refresh();

        $this->assertSame($scheme->name, $scheme->name);
        $this->assertNotSame($scheme->name, $schedule->scheme_name_snapshot);
        $this->assertSame('Skema Uji Sertifikasi', $schedule->scheme_name_snapshot);
        $this->assertDatabaseHas('assessment_schedule_histories', [
            'assessment_schedule_id' => $schedule->id,
            'action' => 'created',
        ]);
    }

    public function test_upcoming_reminder_is_sent_once(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        $registration = $this->context($mitra, $tuk, $scheme)[4];
        $schedule = $this->schedule($mitra, $tuk, $scheme, [
            'status' => ScheduleStatus::Open,
            'assessment_date' => now()->addDay()->toDateString(),
        ]);

        $this->actingAs($admin)->post(route('assessment-schedules.participants.store', $schedule), [
            'registration_id' => $registration->id,
        ])->assertSessionHasNoErrors();

        $this->artisan('app:send-schedule-reminders')->assertSuccessful();
        $this->artisan('app:send-schedule-reminders')->assertSuccessful();

        $this->assertSame(1, Notification::query()
            ->where('user_id', $registration->applicant->user_id)
            ->where('type', 'schedule.upcoming')
            ->count());
    }

    public function test_scheduling_pages_render_for_authorized_admin(): void
    {
        [$admin, $mitra, $tuk, $scheme] = $this->context();
        $schedule = $this->schedule($mitra, $tuk, $scheme, ['status' => ScheduleStatus::Open]);

        $this->actingAs($admin)->get(route('assessment-schedules.index'))->assertOk();
        $this->actingAs($admin)->get(route('assessment-schedules.create'))->assertOk();
        $this->actingAs($admin)->get(route('assessment-schedules.show', $schedule))->assertOk();
        $this->actingAs($admin)->get(route('assessment-schedules.edit', $schedule))->assertOk();
        $this->actingAs($admin)->get(route('assessment-schedules.calendar'))->assertOk();
        $this->actingAs($admin)->get(route('assessment-schedules.participants.index', $schedule))->assertOk();
    }

    public function test_scheduling_permission_matrix_and_route_protection(): void
    {
        [$admin, $mitra, $tuk] = $this->context();
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $mitra->id]);
        $adminTuk = User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $tuk->id]);
        $asesor = User::factory()->withRole(UserRole::Asesor)->create();
        $direktur = User::factory()->withRole(UserRole::Direktur)->create();
        $asesi = User::factory()->withRole(UserRole::Asesi)->create();

        $this->assertTrue($admin->can('assessment-schedule.create'));
        $this->assertTrue($adminMitra->can('assessment-schedule.view'));
        $this->assertTrue($adminMitra->can('assessment-schedule.export'));
        $this->assertFalse($adminMitra->can('assessment-schedule.create'));
        $this->assertTrue($adminTuk->can('assessment-schedule.view-calendar'));
        $this->assertFalse($adminTuk->can('assessment-schedule.manage-participants'));
        $this->assertTrue($asesor->can('assessment-schedule.view'));
        $this->assertTrue($asesor->can('assessment-schedule.view-calendar'));
        $this->assertFalse($asesor->can('assessment-schedule.create'));
        $this->assertTrue($direktur->can('assessment-schedule.export'));
        $this->assertFalse($direktur->can('assessment-schedule.cancel'));
        $this->assertTrue($asesi->can('assessment-schedule.view-own'));
        $this->assertFalse($asesi->can('assessment-schedule.view'));

        $this->actingAs($asesi)->get(route('assessment-schedules.index'))->assertForbidden();
        $this->actingAs($adminMitra)->get(route('assessment-schedules.create'))->assertForbidden();
    }

    /**
     * @return array{0: User, 1: Mitra, 2: Tuk, 3: Scheme}
     */
    private function context(?Mitra $mitra = null, ?Tuk $tuk = null, ?Scheme $scheme = null): array
    {
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        $mitra ??= Mitra::factory()->create(['status' => MitraStatus::Active, 'is_active' => true]);
        $tuk ??= Tuk::factory()->create(['mitra_id' => $mitra->id, 'status' => TukStatus::Active, 'is_active' => true]);
        $scheme ??= Scheme::factory()->create(['name' => 'Skema Uji Sertifikasi']);

        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $applicant = Applicant::factory()->create(['user_id' => $asesi->id]);

        $registration = Registration::factory()->verified()->create([
            'applicant_id' => $applicant->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'scheme_id' => $scheme->id,
            'verified_by' => $admin->id,
        ]);

        $apl01 = Apl01Form::create([
            'registration_id' => $registration->id,
            'applicant_id' => $applicant->id,
            'form_number' => 'APL01/'.$registration->registration_number,
            'status' => FormStatus::Verified,
        ]);

        Apl02Form::create([
            'registration_id' => $registration->id,
            'applicant_id' => $applicant->id,
            'apl01_form_id' => $apl01->id,
            'scheme_id' => $scheme->id,
            'form_number' => 'APL02/'.$registration->registration_number,
            'status' => Apl02Status::Accepted,
        ]);

        return [$admin, $mitra, $tuk, $scheme, $registration];
    }

    /**
     * @return array{0: User, 1: Registration}
     */
    private function participantContext(Mitra $mitra, Tuk $tuk, Scheme $scheme): array
    {
        [, , , , $registration] = $this->context($mitra, $tuk, $scheme);

        return [$registration->applicant->user, $registration];
    }

    private function schedule(Mitra $mitra, Tuk $tuk, Scheme $scheme, array $overrides = []): AssessmentSchedule
    {
        return AssessmentSchedule::create([
            'schedule_number' => 'JAD-TEST-'.fake()->unique()->numerify('######'),
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'title' => 'Jadwal Uji',
            'assessment_date' => now()->addDays(7)->toDateString(),
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'participant_capacity' => 5,
            'participant_count' => 0,
            'status' => ScheduleStatus::Open,
            'scheme_name_snapshot' => $scheme->name,
            'tuk_name_snapshot' => $tuk->name,
            ...$overrides,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function scheduleData(Mitra $mitra, Tuk $tuk, Scheme $scheme): array
    {
        return [
            'title' => 'Jadwal Asesmen Uji',
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'assessment_date' => now()->addDays(7)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'registration_deadline' => now()->addDays(6)->toDateString(),
            'participant_capacity' => 5,
            'location_name' => 'Ruang Asesmen Utama',
            'room_name' => 'Ruang 1',
            'notes' => 'Hadir 30 menit sebelum asesmen.',
        ];
    }
}
