<?php

namespace Tests\Feature\AssessmentExecution;

use App\Enums\Apl02Status;
use App\Enums\AssessmentCriterionStatus;
use App\Enums\AssessmentDocumentationStatus;
use App\Enums\AssessmentEvidenceType;
use App\Enums\AssessmentStatus;
use App\Enums\AssessorAssignmentRole;
use App\Enums\AssessorAssignmentStatus;
use App\Enums\AssessorStatus;
use App\Enums\FormStatus;
use App\Enums\MitraStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ScheduleApplicantStatus;
use App\Enums\ScheduleStatus;
use App\Enums\TukStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentEvidence;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionCriterion;
use App\Modules\AssessmentExecution\Services\AssessmentEvidenceService;
use App\Modules\AssessmentExecution\Services\AssessmentExecutionService;
use App\Modules\AssessmentExecution\Services\AssessmentObservationService;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\SchemeManagement\Models\AssessmentInstrument;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Models\SchemeVersion;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorQualification;
use App\Modules\UserManagement\Models\AssessorScheme;
use Database\Seeders\RbacSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssessmentExecutionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        Storage::fake('local');
    }

    public function test_assessor_only_sees_assigned_executions(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);

        $this->actingAs($ctx['assessorUser'])
            ->get(route('assessment-executions.my.index'))
            ->assertOk()
            ->assertSee($execution->execution_number);
    }

    public function test_assessor_cannot_open_another_assessors_execution(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);

        $other = $this->assessor($ctx, authority: true);

        $this->actingAs($other['user'])
            ->get(route('assessment-executions.show', $execution))
            ->assertForbidden();
    }

    public function test_assessor_can_open_assigned_applicant_profile(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);

        $this->actingAs($ctx['assessorUser'])
            ->get(route('assessment-executions.show', $execution))
            ->assertOk()
            ->assertSee($ctx['registration']->applicant->name)
            ->assertSee('Data Asesi');
    }

    public function test_execution_cannot_start_without_prerequisites(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $ctx['registration']->forceFill(['status' => RegistrationStatus::Submitted])->save();

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-executions.start', $execution))
            ->assertSessionHasErrors();

        $this->assertSame(AssessmentStatus::NotStarted, $execution->refresh()->status);
    }

    public function test_instruments_follow_scheme_and_scheme_version(): void
    {
        $ctx = $this->context();
        $matching = $this->instrument($ctx, 'INS-MATCH', version: '1.0', schemeVersionId: $ctx['schemeVersion']->id);
        $otherScheme = Scheme::factory()->create();
        $wrong = AssessmentInstrument::create([
            'scheme_id' => $otherScheme->id,
            'code' => 'INS-OTHER',
            'title' => 'Instrumen skema lain',
            'type' => 'written_test',
            'instrument_type' => 'written_test',
            'version' => '1.0',
            'status' => 'active',
            'is_active' => true,
        ]);

        $execution = $this->execution($ctx);

        $ids = $execution->executionInstruments->pluck('assessment_instrument_id')->all();

        $this->assertContains($matching->id, $ids);
        $this->assertNotContains($wrong->id, $ids);
    }

    public function test_instrument_snapshot_does_not_change_when_master_is_updated(): void
    {
        $ctx = $this->context();
        $instrument = $this->instrument($ctx, 'INS-SNAP');
        $execution = $this->execution($ctx);

        $executionInstrument = $execution->executionInstruments()->firstOrFail();
        $originalSnapshot = $executionInstrument->instrument_snapshot;

        $section = $instrument->sections()->firstOrFail();
        $section->forceFill(['title' => 'Judul diubah setelah snapshot'])->save();
        $instrument->forceFill(['title' => 'Master berubah'])->save();

        $this->assertSame($originalSnapshot, $executionInstrument->refresh()->instrument_snapshot);
        $this->assertNotSame('Master berubah', $executionInstrument->instrument_snapshot['title']);
    }

    public function test_assessor_can_save_instrument_as_draft(): void
    {
        $ctx = $this->context();
        $this->instrument($ctx, 'INS-DRAFT');
        $execution = $this->execution($ctx);
        $executionInstrument = $execution->executionInstruments()->firstOrFail();
        $itemId = $executionInstrument->instrument_snapshot['sections'][0]['items'][0]['id'];

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-executions.instruments.fill', [$execution, $executionInstrument]), [
                'responses' => [
                    ['item_id' => $itemId, 'response_value' => 'yes', 'notes' => 'Sesuai prosedur.'],
                ],
            ])
            ->assertRedirect(route('assessment-executions.show', $execution));

        $this->assertDatabaseHas('assessment_instrument_responses', [
            'assessment_execution_instrument_id' => $executionInstrument->id,
            'assessment_instrument_item_id' => $itemId,
            'filled_by' => $ctx['assessorUser']->id,
        ]);
    }

    public function test_assessor_can_add_private_evidence(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-executions.evidences.store', $execution), [
                'title' => 'Foto pelaksanaan',
                'evidence_type' => AssessmentEvidenceType::Observation->value,
                'file' => UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf'),
            ])
            ->assertRedirect(route('assessment-executions.show', $execution));

        $evidence = AssessmentEvidence::query()->firstOrFail();
        Storage::disk('local')->assertExists($evidence->file_path);
    }

    public function test_evidence_can_be_linked_to_performance_criterion(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $criterion = $execution->criteria()->firstOrFail();

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-executions.evidences.store', $execution), [
                'title' => 'Bukti KUK',
                'evidence_type' => AssessmentEvidenceType::Portfolio->value,
                'content' => 'Ringkasan bukti.',
                'competency_unit_id' => $criterion->competency_unit_id,
                'performance_criteria_id' => $criterion->performance_criteria_id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('assessment_evidences', [
            'assessment_id' => $execution->id,
            'performance_criteria_id' => $criterion->performance_criteria_id,
        ]);
    }

    public function test_private_evidence_cannot_be_downloaded_without_authorization(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);

        $this->actingAs($ctx['assessorUser'])->post(route('assessment-executions.evidences.store', $execution), [
            'title' => 'Dokumen rahasia',
            'evidence_type' => AssessmentEvidenceType::Other->value,
            'file' => UploadedFile::fake()->create('rahasia.pdf', 20, 'application/pdf'),
        ]);

        $evidence = AssessmentEvidence::query()->firstOrFail();

        $other = $this->assessor($ctx, authority: true);
        $this->actingAs($other['user'])->get(route('assessment-evidences.download', $evidence))->assertForbidden();

        Auth::guard('web')->logout();

        $this->get(route('assessment-evidences.download', $evidence))
            ->assertRedirect(route('login'));
    }

    public function test_assessor_can_create_observation_note(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-executions.observations.store', $execution), [
                'method' => 'observation',
                'observed_at' => now()->format('Y-m-d H:i:s'),
                'activity' => 'Peserta melakukan simulasi.',
                'notes' => 'Berjalan sesuai SOP.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('assessment_observations', [
            'assessment_execution_id' => $execution->id,
            'assessor_id' => $ctx['assessor']->id,
            'version' => 1,
        ]);
    }

    public function test_observation_update_is_recorded_in_history(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);

        $observation = app(AssessmentObservationService::class)->create($execution, [
            'method' => 'interview',
            'observed_at' => now(),
            'activity' => 'Wawancara awal.',
        ], $ctx['assessorUser'], Request::create('/'));

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-executions.observations.update', [$execution, $observation]), [
                'method' => 'interview',
                'observed_at' => now()->format('Y-m-d H:i:s'),
                'activity' => 'Wawancara diperbarui.',
            ])
            ->assertRedirect();

        $this->assertSame(2, $observation->refresh()->version);
        $this->assertDatabaseHas('assessment_execution_histories', [
            'assessment_execution_id' => $execution->id,
            'action' => 'observation_updated',
        ]);
    }

    public function test_submission_is_blocked_when_documentation_incomplete(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-executions.submit', $execution))
            ->assertSessionHasErrors('dokumentasi');

        $this->assertNotSame(AssessmentStatus::Submitted, $execution->refresh()->status);
    }

    public function test_submitted_documentation_is_locked(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $this->completeDocumentation($ctx, $execution);

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-executions.submit', $execution))
            ->assertRedirect();

        $this->assertSame(AssessmentStatus::Submitted, $execution->refresh()->status);
        $this->assertSame(AssessmentDocumentationStatus::Submitted, $execution->documentation_status);

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-executions.notes.update', $execution), ['execution_notes' => 'Perubahan tidak sah'])
            ->assertSessionHasErrors('dokumentasi');
    }

    public function test_documentation_can_be_returned_for_correction(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $this->completeDocumentation($ctx, $execution);

        $this->actingAs($ctx['assessorUser'])->post(route('assessment-executions.submit', $execution));

        $this->actingAs($ctx['admin'])
            ->post(route('assessment-executions.return', $execution), ['reason' => 'Catatan observasi perlu dilengkapi.'])
            ->assertRedirect();

        $execution->refresh();
        $this->assertSame(AssessmentStatus::ReturnedForCorrection, $execution->status);
        $this->assertSame('Catatan observasi perlu dilengkapi.', $execution->return_reason);
        $this->assertSame(1, $execution->correction_count);
    }

    public function test_revision_after_return_is_saved_in_history(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $this->completeDocumentation($ctx, $execution);

        $this->actingAs($ctx['assessorUser'])->post(route('assessment-executions.submit', $execution));
        $this->actingAs($ctx['admin'])->post(route('assessment-executions.return', $execution), ['reason' => 'Perbaiki catatan pelaksanaan.']);

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-executions.notes.update', $execution), ['execution_notes' => 'Catatan pelaksanaan telah diperbaiki.'])
            ->assertRedirect();

        $this->assertDatabaseHas('assessment_execution_histories', [
            'assessment_execution_id' => $execution->id,
            'action' => 'returned_for_correction',
        ]);
        $this->assertDatabaseHas('assessment_execution_histories', [
            'assessment_execution_id' => $execution->id,
            'action' => 'notes_updated',
        ]);
    }

    public function test_admin_lsp_actions_are_limited_by_permission(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);

        $this->actingAs($ctx['admin'])
            ->post(route('assessment-executions.start', $execution))
            ->assertForbidden();

        $this->actingAs($ctx['admin'])
            ->post(route('assessment-executions.notes.update', $execution), ['execution_notes' => 'Admin tidak boleh mengubah catatan asesor.'])
            ->assertForbidden();
    }

    public function test_admin_mitra_cannot_access_other_mitra(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);

        $otherMitra = Mitra::factory()->create(['status' => MitraStatus::Active, 'is_active' => true]);
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $otherMitra->id]);

        $this->actingAs($adminMitra)
            ->get(route('assessment-executions.show', $execution))
            ->assertForbidden();
    }

    public function test_admin_tuk_cannot_access_other_tuk(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);

        $otherMitra = Mitra::factory()->create(['status' => MitraStatus::Active, 'is_active' => true]);
        $otherTuk = Tuk::factory()->create(['mitra_id' => $otherMitra->id, 'status' => TukStatus::Active, 'is_active' => true]);
        $adminTuk = User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $otherTuk->id]);

        $this->actingAs($adminTuk)
            ->get(route('assessment-executions.show', $execution))
            ->assertForbidden();
    }

    public function test_competency_result_is_not_set_automatically(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $this->completeDocumentation($ctx, $execution);

        $this->actingAs($ctx['assessorUser'])->post(route('assessment-executions.submit', $execution));

        $this->assertSame(0, AssessmentResult::query()->where('assessment_id', $execution->id)->count());
        $this->assertNull($execution->refresh()->recommendation);
        $this->assertTrue($execution->criteria->every(
            fn (AssessmentExecutionCriterion $criterion): bool => in_array($criterion->assessment_status, [
                AssessmentCriterionStatus::NotAssessed,
                AssessmentCriterionStatus::InProgress,
                AssessmentCriterionStatus::Documented,
                AssessmentCriterionStatus::NeedsFollowUp,
            ], true),
        ));
    }

    public function test_execution_number_is_unique_per_record(): void
    {
        $ctx = $this->context();
        $first = $this->execution($ctx);

        $secondRegistration = Registration::factory()->verified()->create([
            'applicant_id' => Applicant::factory(),
            'mitra_id' => $ctx['mitra']->id,
            'tuk_id' => $ctx['tuk']->id,
            'scheme_id' => $ctx['scheme']->id,
            'scheme_version_id' => $ctx['schemeVersion']->id,
        ]);

        ScheduleApplicant::create([
            'assessment_schedule_id' => $ctx['schedule']->id,
            'registration_id' => $secondRegistration->id,
            'applicant_id' => $secondRegistration->applicant_id,
            'status' => ScheduleApplicantStatus::Registered,
            'registered_at' => now(),
        ]);

        $this->attachForms($secondRegistration);

        $second = app(AssessmentExecutionService::class)
            ->ensureFor($ctx['schedule'], $secondRegistration, $ctx['admin'], Request::create('/'));

        $this->assertNotSame($first->execution_number, $second->execution_number);
        $this->assertSame(2, Assessment::query()->whereNotNull('execution_number')->count());
    }

    public function test_ensure_execution_is_idempotent_within_transaction(): void
    {
        $ctx = $this->context();
        $first = $this->execution($ctx);
        $second = $this->execution($ctx);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Assessment::query()->count());
    }

    public function test_duplicate_execution_for_same_schedule_and_registration_is_rejected_by_database(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);

        $this->expectException(QueryException::class);

        Assessment::create([
            'execution_number' => 'EKS-DUPLICATE-1',
            'registration_id' => $execution->registration_id,
            'assessment_schedule_id' => $execution->assessment_schedule_id,
            'status' => AssessmentStatus::NotStarted,
            'documentation_status' => AssessmentDocumentationStatus::Draft,
        ]);
    }

    public function test_endpoints_do_not_leak_other_execution_data(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);

        $other = $this->assessor($ctx, authority: true);

        $this->actingAs($other['user'])
            ->get(route('assessment-executions.show', $execution))
            ->assertForbidden();

        $this->actingAs($other['user'])
            ->post(route('assessment-executions.observations.store', $execution), [
                'method' => 'observation',
                'observed_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertForbidden();
    }

    public function test_admin_lsp_can_create_and_archive_instrument(): void
    {
        $ctx = $this->context();

        $this->actingAs($ctx['admin'])
            ->post(route('assessment-instruments.store'), [
                'scheme_id' => $ctx['scheme']->id,
                'code' => 'INS-NEW-01',
                'title' => 'Instrumen Baru',
                'instrument_type' => 'observation',
                'version' => '1.0',
                'status' => 'active',
                'sections' => [
                    [
                        'title' => 'Bagian 1',
                        'items' => [
                            ['item_code' => '1.1', 'question' => 'Apakah prosedur dijalankan?', 'response_type' => 'yes_no'],
                        ],
                    ],
                ],
            ])
            ->assertRedirect();

        $instrument = AssessmentInstrument::query()->where('code', 'INS-NEW-01')->firstOrFail();
        $this->assertSame(1, $instrument->sections()->count());

        $this->actingAs($ctx['admin'])
            ->post(route('assessment-instruments.archive', $instrument))
            ->assertRedirect();

        $this->assertSame('archived', $instrument->refresh()->status->value);
    }

    public function test_instrument_options_reject_script_payload(): void
    {
        $ctx = $this->context();

        $this->actingAs($ctx['admin'])
            ->post(route('assessment-instruments.store'), [
                'scheme_id' => $ctx['scheme']->id,
                'code' => 'INS-XSS-01',
                'title' => 'Instrumen Berbahaya',
                'instrument_type' => 'written_test',
                'version' => '1.0',
                'status' => 'draft',
                'sections' => [
                    [
                        'title' => 'Bagian 1',
                        'items' => [
                            ['item_code' => '1.1', 'question' => 'Pilih', 'response_type' => 'single_choice', 'options' => '<script>alert(1)</script>'],
                        ],
                    ],
                ],
            ])
            ->assertSessionHasErrors('sections');

        $this->assertDatabaseMissing('assessment_instruments', ['code' => 'INS-XSS-01']);
    }

    public function test_asesi_cannot_access_execution_management(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);

        $asesiUser = User::factory()->withRole(UserRole::Asesi)->create();

        $this->actingAs($asesiUser)
            ->get(route('assessment-executions.index'))
            ->assertForbidden();
    }

    /**
     * @return array<string, mixed>
     */
    private function context(): array
    {
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        $mitra = Mitra::factory()->create(['status' => MitraStatus::Active, 'is_active' => true]);
        $tuk = Tuk::factory()->create(['mitra_id' => $mitra->id, 'status' => TukStatus::Active, 'is_active' => true]);
        $scheme = Scheme::factory()->create();
        $schemeVersion = SchemeVersion::create([
            'scheme_id' => $scheme->id,
            'version' => '1.0',
            'code' => 'SV-'.$scheme->id.'-1.0',
            'name' => $scheme->name,
            'is_current' => true,
            'effective_from' => now()->subMonth()->toDateString(),
        ]);

        $registration = Registration::factory()->verified()->create([
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'scheme_id' => $scheme->id,
            'scheme_version_id' => $schemeVersion->id,
        ]);

        $this->attachForms($registration);

        $unit = CompetencyUnit::factory()->create(['scheme_id' => $scheme->id]);
        $element = CompetencyElement::factory()->create(['competency_unit_id' => $unit->id]);
        PerformanceCriterion::factory()->create(['competency_element_id' => $element->id]);

        $schedule = AssessmentSchedule::create([
            'schedule_number' => 'JAD-EKS-'.fake()->unique()->numerify('######'),
            'scheme_id' => $scheme->id,
            'scheme_version_id' => $schemeVersion->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'title' => 'Jadwal Pelaksanaan Uji',
            'assessment_date' => now()->addDays(3)->toDateString(),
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
            'applicant_id' => $registration->applicant_id,
            'status' => ScheduleApplicantStatus::Registered,
            'registered_at' => now(),
        ]);

        $assessorData = $this->assessorFrom($mitra, $tuk, $scheme);

        ScheduleAssessor::create([
            'assignment_number' => 'TGS-EKS-'.fake()->unique()->numerify('######'),
            'assessment_schedule_id' => $schedule->id,
            'assessor_id' => $assessorData['assessor']->id,
            'role' => AssessorAssignmentRole::LeadAssessor,
            'status' => AssessorAssignmentStatus::Confirmed,
            'assigned_at' => now(),
            'assigned_by' => $admin->id,
        ]);

        return [
            'admin' => $admin,
            'mitra' => $mitra,
            'tuk' => $tuk,
            'scheme' => $scheme,
            'schemeVersion' => $schemeVersion,
            'registration' => $registration,
            'schedule' => $schedule,
            'assessorUser' => $assessorData['user'],
            'assessor' => $assessorData['assessor'],
        ];
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private function execution(array $ctx, bool $assertPrerequisites = true): Assessment
    {
        $service = app(AssessmentExecutionService::class);
        $request = Request::create('/');

        if ($assertPrerequisites) {
            return $service->ensureFor($ctx['schedule'], $ctx['registration'], $ctx['admin'], $request);
        }

        return $service->ensureFor($ctx['schedule'], $ctx['registration'], $ctx['admin'], $request);
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private function instrument(array $ctx, string $code, string $version = '1.0', ?int $schemeVersionId = null): AssessmentInstrument
    {
        $instrument = AssessmentInstrument::create([
            'scheme_id' => $ctx['scheme']->id,
            'scheme_version_id' => $schemeVersionId,
            'code' => $code,
            'title' => 'Instrumen '.$code,
            'type' => 'written_test',
            'instrument_type' => 'written_test',
            'version' => $version,
            'status' => 'active',
            'is_active' => true,
            'effective_date' => now()->subDay()->toDateString(),
        ]);

        $section = $instrument->sections()->create([
            'title' => 'Bagian 1',
            'sequence' => 1,
            'is_required' => true,
        ]);

        $section->items()->create([
            'item_code' => '1.1',
            'question' => 'Apakah prosedur dijalankan?',
            'response_type' => 'yes_no',
            'is_required' => true,
            'sequence' => 1,
        ]);

        return $instrument;
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private function completeDocumentation(array $ctx, Assessment $execution): void
    {
        $service = app(AssessmentExecutionService::class);
        $request = Request::create('/');

        $service->savePlan($execution, [
            'objectives' => 'Memastikan kompetensi asesi.',
            'scope' => 'Seluruh unit kompetensi skema.',
            'methods' => ['written_test', 'observation'],
            'location' => 'TUK Uji',
            'notes' => 'Persiapan lengkap.',
        ], $ctx['assessorUser'], $request);

        foreach ($execution->executionInstruments()->with('responses')->get() as $executionInstrument) {
            $responses = [];
            foreach ($executionInstrument->instrument_snapshot['sections'] ?? [] as $section) {
                foreach ($section['items'] ?? [] as $item) {
                    $responses[] = ['item_id' => $item['id'], 'response_value' => 'yes'];
                }
            }

            if ($responses !== []) {
                $service->saveInstrumentResponses($executionInstrument, $responses, $ctx['assessorUser'], $request);
            }
        }

        foreach ($execution->criteria()->get() as $criterion) {
            $criterion->forceFill([
                'assessment_status' => AssessmentCriterionStatus::Documented,
                'assessor_notes' => 'Terdokumentasi.',
            ])->save();
        }

        app(AssessmentEvidenceService::class)->create($execution, [
            'title' => 'Bukti pelaksanaan',
            'evidence_type' => AssessmentEvidenceType::Observation->value,
            'content' => 'Ringkasan bukti pelaksanaan.',
        ], null, $ctx['assessorUser'], $request);

        app(AssessmentObservationService::class)->create($execution, [
            'method' => 'observation',
            'observed_at' => now(),
            'activity' => 'Observasi pelaksanaan.',
        ], $ctx['assessorUser'], $request);

        $service->updateNotes($execution, 'Seluruh tahapan pelaksanaan telah didokumentasikan.', $ctx['assessorUser'], $request);
    }

    private function attachForms(Registration $registration): void
    {
        Apl01Form::factory()->create([
            'registration_id' => $registration->id,
            'status' => FormStatus::Verified,
        ]);

        Apl02Form::factory()->create([
            'registration_id' => $registration->id,
            'status' => Apl02Status::Accepted,
        ]);
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @return array{user: User, assessor: Assessor}
     */
    private function assessor(array $ctx, bool $authority = true): array
    {
        return $this->assessorFrom($ctx['mitra'], $ctx['tuk'], $ctx['scheme'], $authority);
    }

    /**
     * @return array{user: User, assessor: Assessor}
     */
    private function assessorFrom(Mitra $mitra, Tuk $tuk, Scheme $scheme, bool $authority = true): array
    {
        $user = User::factory()->withRole(UserRole::Asesor)->create();
        $assessor = Assessor::factory()->create([
            'user_id' => $user->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'status' => AssessorStatus::Active,
            'is_active' => true,
        ]);

        if ($authority) {
            AssessorScheme::create([
                'assessor_id' => $assessor->id,
                'scheme_id' => $scheme->id,
                'assigned_at' => now()->subMonth()->toDateString(),
                'expires_at' => now()->addYear()->toDateString(),
                'is_active' => true,
            ]);
        }

        AssessorQualification::factory()->create([
            'assessor_id' => $assessor->id,
            'expires_at' => now()->addYear()->toDateString(),
            'is_active' => true,
        ]);

        return ['user' => $user, 'assessor' => $assessor];
    }
}
