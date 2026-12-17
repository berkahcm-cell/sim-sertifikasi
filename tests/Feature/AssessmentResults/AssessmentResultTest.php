<?php

namespace Tests\Feature\AssessmentResults;

use App\Enums\Apl02Status;
use App\Enums\AssessmentEvidenceType;
use App\Enums\AssessmentResultStatus;
use App\Enums\AssessorAssignmentRole;
use App\Enums\AssessorAssignmentStatus;
use App\Enums\AssessorRecommendationStatus;
use App\Enums\AssessorStatus;
use App\Enums\CompetencyResult;
use App\Enums\FormStatus;
use App\Enums\MitraStatus;
use App\Enums\ScheduleApplicantStatus;
use App\Enums\ScheduleStatus;
use App\Enums\TukStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentEvidence;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\AssessmentExecution\Services\AssessmentEvidenceService;
use App\Modules\AssessmentExecution\Services\AssessmentExecutionService;
use App\Modules\AssessmentResults\Services\AssessmentResultService;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\Scheduling\Models\ScheduleAssessor;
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
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssessmentResultTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        Storage::fake('local');
    }

    public function test_assessor_only_sees_and_opens_assigned_results(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);

        $this->actingAs($ctx['assessorUser'])
            ->get(route('assessment-results.my.index'))
            ->assertOk()
            ->assertSee($execution->execution_number);

        $this->actingAs($ctx['assessorUser'])
            ->get(route('assessment-results.open', $execution))
            ->assertRedirect();

        $this->assertDatabaseHas('assessment_results', [
            'assessment_execution_id' => $execution->id,
            'registration_id' => $ctx['registration']->id,
        ]);
    }

    public function test_assessor_cannot_open_another_assessors_result(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $result = $this->openResult($ctx, $execution);

        $other = $this->assessorFrom($ctx['mitra'], $ctx['tuk'], $ctx['scheme']);

        $this->actingAs($other['user'])
            ->get(route('assessment-results.show', $result))
            ->assertForbidden();

        $this->actingAs($other['user'])
            ->get(route('assessment-results.my.index'))
            ->assertOk()
            ->assertDontSee($execution->execution_number);
    }

    public function test_result_details_follow_scheme_and_include_all_kuk(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $result = $this->openResult($ctx, $execution);

        $criteriaIds = $execution->criteria()->pluck('performance_criteria_id')->sort()->values()->all();
        $detailIds = $result->details()->pluck('performance_criteria_id')->sort()->values()->all();

        $this->assertSame($criteriaIds, $detailIds);
    }

    public function test_all_kuk_must_be_assessed_before_submission(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $result = $this->openResult($ctx, $execution);

        $first = $result->details()->firstOrFail();
        $this->saveDetails($ctx, $result, [
            ['detail_id' => $first->id, 'result' => CompetencyResult::Competent->value, 'justification' => 'Bukti observasi menunjukkan kompetensi.'],
        ]);

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-results.submit', $result), $this->recommendationPayload(AssessorRecommendationStatus::Competent->value))
            ->assertSessionHasErrors('recommendation');

        $this->assertSame(AssessmentResultStatus::InProgress, $result->refresh()->result_status);
    }

    public function test_assessed_kuk_requires_justification(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $result = $this->openResult($ctx, $execution);
        $detail = $result->details()->firstOrFail();

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-results.details.save', $result), [
                'details' => [
                    ['detail_id' => $detail->id, 'result' => CompetencyResult::Competent->value, 'justification' => ''],
                ],
            ])
            ->assertSessionHasErrors('details');

        $this->assertSame(CompetencyResult::NotAssessed, $detail->refresh()->result);
    }

    public function test_evidence_can_be_linked_to_the_correct_kuk_only(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $result = $this->openResult($ctx, $execution);
        $detail = $result->details()->firstOrFail();
        $evidence = $this->evidence($ctx, $execution);

        $otherExecution = $this->secondExecution($ctx);
        $otherEvidence = $this->evidence($ctx, $otherExecution);

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-results.evidences.link', $result), [
                'assessment_evidence_id' => $evidence->id,
                'detail_ids' => [$detail->id],
                'relevance_notes' => 'Bukti relevan dengan KUK ini.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('assessment_result_evidences', [
            'assessment_result_detail_id' => $detail->id,
            'assessment_evidence_id' => $evidence->id,
        ]);

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-results.evidences.link', $result), [
                'assessment_evidence_id' => $otherEvidence->id,
                'detail_ids' => [$detail->id],
            ])
            ->assertSessionHasErrors('assessment_evidence_id');
    }

    public function test_recommendation_cannot_be_submitted_when_incomplete(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $result = $this->openResult($ctx, $execution);

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-results.submit', $result), $this->recommendationPayload(AssessorRecommendationStatus::NotYetCompetent->value))
            ->assertSessionHasErrors('recommendation');

        $this->assertNotSame(AssessorRecommendationStatus::Competent, $result->refresh()->assessor_recommendation);
    }

    public function test_result_is_locked_after_submission(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $result = $this->completeResult($ctx, $execution);

        $this->assertSame(AssessmentResultStatus::Submitted, $result->result_status);

        $detail = $result->details()->firstOrFail();

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-results.details.save', $result), [
                'details' => [
                    ['detail_id' => $detail->id, 'result' => CompetencyResult::NotYetCompetent->value, 'justification' => 'Perubahan tidak sah setelah submit.'],
                ],
            ])
            ->assertForbidden();

        $this->assertSame(CompetencyResult::Competent, $detail->refresh()->result);
    }

    public function test_returned_report_creates_history(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $result = $this->completeResult($ctx, $execution);

        $this->actingAs($ctx['admin'])
            ->post(route('assessment-results.review.return', $result), ['reason' => 'Justifikasi KUK perlu diperjelas.'])
            ->assertRedirect();

        $result->refresh();
        $this->assertSame(AssessmentResultStatus::Returned, $result->result_status);
        $this->assertSame(1, $result->version_number);
        $this->assertDatabaseHas('assessment_result_reviews', [
            'assessment_result_id' => $result->id,
            'review_status' => 'returned',
        ]);

        $this->assertDatabaseHas('assessment_result_histories', [
            'assessment_result_id' => $result->id,
            'action' => 'returned',
            'previous_status' => AssessmentResultStatus::Submitted->value,
            'new_status' => AssessmentResultStatus::Returned->value,
        ]);
    }

    public function test_revision_preserves_previous_version(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $result = $this->completeResult($ctx, $execution);

        $this->actingAs($ctx['admin'])
            ->post(route('assessment-results.review.return', $result), ['reason' => 'Justifikasi KUK perlu diperjelas.'])
            ->assertRedirect();

        $result->refresh();
        $detail = $result->details()->firstOrFail();
        $oldJustification = $detail->justification;

        $this->saveDetails($ctx, $result, [
            ['detail_id' => $detail->id, 'result' => CompetencyResult::Competent->value, 'justification' => 'Justifikasi diperbarui setelah pengembalian.'],
        ]);

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-results.submit', $result), $this->recommendationPayload(AssessorRecommendationStatus::Competent->value))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $result->refresh();
        $this->assertSame(AssessmentResultStatus::Resubmitted, $result->result_status);
        $this->assertSame(2, $result->version_number);

        $history = $result->histories()->where('action', 'submitted')->firstOrFail();
        $this->assertSame($oldJustification, $history->metadata['details'][0]['justification']);
        $this->assertDatabaseHas('assessment_result_histories', [
            'assessment_result_id' => $result->id,
            'action' => 'resubmitted',
        ]);
    }

    public function test_reviewer_cannot_change_k_bk_directly(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $result = $this->completeResult($ctx, $execution);
        $detail = $result->details()->firstOrFail();

        $this->actingAs($ctx['admin'])
            ->post(route('assessment-results.details.save', $result), [
                'details' => [
                    ['detail_id' => $detail->id, 'result' => CompetencyResult::NotYetCompetent->value, 'justification' => 'Reviewer tidak berwenang mengubah.'],
                ],
            ])
            ->assertForbidden();

        $this->assertSame(CompetencyResult::Competent, $detail->refresh()->result);
    }

    public function test_asesi_cannot_manipulate_result(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $result = $this->openResult($ctx, $execution);
        $detail = $result->details()->firstOrFail();

        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $ctx['registration']->applicant->forceFill(['user_id' => $asesi->id])->save();

        $this->actingAs($asesi)
            ->get(route('assessment-results.show', $result))
            ->assertOk()
            ->assertDontSee('Catatan Internal Asesor');

        $this->actingAs($asesi)
            ->get(route('assessment-results.open', $execution))
            ->assertForbidden();

        $this->actingAs($asesi)
            ->post(route('assessment-results.details.save', $result), [
                'details' => [
                    ['detail_id' => $detail->id, 'result' => CompetencyResult::Competent->value, 'justification' => 'Asesi mencoba mengubah hasil.'],
                ],
            ])
            ->assertForbidden();

        $this->assertSame(CompetencyResult::NotAssessed, $detail->refresh()->result);
    }

    public function test_admin_mitra_cannot_access_other_mitra_result(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $result = $this->openResult($ctx, $execution);

        $otherMitra = Mitra::factory()->create(['status' => MitraStatus::Active, 'is_active' => true]);
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $otherMitra->id]);

        $this->actingAs($adminMitra)
            ->get(route('assessment-results.show', $result))
            ->assertForbidden();
    }

    public function test_admin_tuk_cannot_access_other_tuk_result(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $result = $this->openResult($ctx, $execution);

        $otherMitra = Mitra::factory()->create(['status' => MitraStatus::Active, 'is_active' => true]);
        $otherTuk = Tuk::factory()->create(['mitra_id' => $otherMitra->id, 'status' => TukStatus::Active, 'is_active' => true]);
        $adminTuk = User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $otherTuk->id]);

        $this->actingAs($adminTuk)
            ->get(route('assessment-results.show', $result))
            ->assertForbidden();
    }

    public function test_recommendation_does_not_issue_certificate_automatically(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $this->completeResult($ctx, $execution);

        $this->assertSame(0, Certificate::query()->count());
        $this->assertSame(0, CertificationDecision::query()->count());
    }

    public function test_pdf_is_only_accessible_by_authorized_users(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);
        $result = $this->completeResult($ctx, $execution);

        $this->actingAs($ctx['assessorUser'])
            ->get(route('assessment-results.pdf', $result))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $other = $this->assessorFrom($ctx['mitra'], $ctx['tuk'], $ctx['scheme']);
        $this->actingAs($other['user'])
            ->get(route('assessment-results.pdf', $result))
            ->assertForbidden();

        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $this->actingAs($asesi)
            ->get(route('assessment-results.pdf', $result))
            ->assertForbidden();
    }

    public function test_duplicate_result_for_same_execution_is_prevented(): void
    {
        $ctx = $this->context();
        $execution = $this->execution($ctx);

        $service = app(AssessmentResultService::class);
        $first = $service->ensureFor($execution, $ctx['assessorUser'], Request::create('/'));
        $second = $service->ensureFor($execution, $ctx['assessorUser'], Request::create('/'));

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, AssessmentResult::query()->where('assessment_execution_id', $execution->id)->count());

        $this->expectException(QueryException::class);

        AssessmentResult::create([
            'assessment_id' => $execution->id,
            'assessment_execution_id' => $execution->id,
            'result' => CompetencyResult::NotAssessed,
        ]);
    }

    // ---------------------------------------------------------------------
    // Fixtures
    // ---------------------------------------------------------------------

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
        $criterion = PerformanceCriterion::factory()->create(['competency_element_id' => $element->id]);

        $secondElement = CompetencyElement::factory()->create(['competency_unit_id' => $unit->id]);
        PerformanceCriterion::factory()->create(['competency_element_id' => $secondElement->id]);

        $schedule = AssessmentSchedule::create([
            'schedule_number' => 'JAD-HAS-'.fake()->unique()->numerify('######'),
            'scheme_id' => $scheme->id,
            'scheme_version_id' => $schemeVersion->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'title' => 'Jadwal Hasil Asesmen',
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
            'assignment_number' => 'TGS-HAS-'.fake()->unique()->numerify('######'),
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
            'criterion' => $criterion,
        ];
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private function execution(array $ctx): Assessment
    {
        return app(AssessmentExecutionService::class)
            ->ensureFor($ctx['schedule'], $ctx['registration'], $ctx['admin'], Request::create('/'));
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private function secondExecution(array $ctx): Assessment
    {
        $registration = Registration::factory()->verified()->create([
            'applicant_id' => Applicant::factory(),
            'mitra_id' => $ctx['mitra']->id,
            'tuk_id' => $ctx['tuk']->id,
            'scheme_id' => $ctx['scheme']->id,
            'scheme_version_id' => $ctx['schemeVersion']->id,
        ]);

        $this->attachForms($registration);

        ScheduleApplicant::create([
            'assessment_schedule_id' => $ctx['schedule']->id,
            'registration_id' => $registration->id,
            'applicant_id' => $registration->applicant_id,
            'status' => ScheduleApplicantStatus::Registered,
            'registered_at' => now(),
        ]);

        return app(AssessmentExecutionService::class)
            ->ensureFor($ctx['schedule'], $registration, $ctx['admin'], Request::create('/'));
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private function openResult(array $ctx, Assessment $execution): AssessmentResult
    {
        return app(AssessmentResultService::class)
            ->ensureFor($execution, $ctx['assessorUser'], Request::create('/'));
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private function completeResult(array $ctx, Assessment $execution): AssessmentResult
    {
        $result = $this->openResult($ctx, $execution);
        $rows = [];

        foreach ($result->details()->with('performanceCriterion')->get() as $detail) {
            $rows[] = [
                'detail_id' => $detail->id,
                'result' => CompetencyResult::Competent->value,
                'justification' => 'Bukti dan observasi menunjukkan KUK '.$detail->performanceCriterion?->code.' terpenuhi.',
                'assessment_method' => 'observation',
            ];
        }

        $this->saveDetails($ctx, $result, $rows);

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-results.submit', $result), $this->recommendationPayload(AssessorRecommendationStatus::Competent->value))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        return $result->refresh();
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function saveDetails(array $ctx, AssessmentResult $result, array $rows): void
    {
        app(AssessmentResultService::class)
            ->saveDetails($result, $rows, $ctx['assessorUser'], Request::create('/'));
    }

    /**
     * @return array<string, mixed>
     */
    private function recommendationPayload(string $recommendation): array
    {
        return [
            'recommendation' => $recommendation,
            'summary' => 'Seluruh KUK telah dinilai berdasarkan bukti asesmen yang relevan.',
            'justification' => 'Asesor menetapkan rekomendasi berdasarkan bukti, observasi, dan ketentuan skema.',
            'special_notes' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private function evidence(array $ctx, Assessment $execution): AssessmentEvidence
    {
        return app(AssessmentEvidenceService::class)->create($execution, [
            'title' => 'Bukti Hasil Asesmen',
            'evidence_type' => AssessmentEvidenceType::Observation->value,
            'content' => 'Ringkasan bukti observasi.',
        ], null, $ctx['assessorUser'], Request::create('/'));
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
     * @return array{user: User, assessor: Assessor}
     */
    private function assessorFrom(Mitra $mitra, Tuk $tuk, Scheme $scheme): array
    {
        $user = User::factory()->withRole(UserRole::Asesor)->create();
        $assessor = Assessor::factory()->create([
            'user_id' => $user->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'status' => AssessorStatus::Active,
            'is_active' => true,
        ]);

        AssessorScheme::create([
            'assessor_id' => $assessor->id,
            'scheme_id' => $scheme->id,
            'assigned_at' => now()->subMonth()->toDateString(),
            'expires_at' => now()->addYear()->toDateString(),
            'is_active' => true,
        ]);

        AssessorQualification::factory()->create([
            'assessor_id' => $assessor->id,
            'expires_at' => now()->addYear()->toDateString(),
            'is_active' => true,
        ]);

        return ['user' => $user, 'assessor' => $assessor];
    }
}
