<?php

namespace Tests\Feature\CertificationDecisions;

use App\Enums\Apl02Status;
use App\Enums\AssessmentEvidenceType;
use App\Enums\AssessmentResultStatus;
use App\Enums\AssessmentStatus;
use App\Enums\AssessorAssignmentRole;
use App\Enums\AssessorAssignmentStatus;
use App\Enums\AssessorRecommendationStatus;
use App\Enums\AssessorStatus;
use App\Enums\CertificationDecisionApprovalStatus;
use App\Enums\CertificationDecisionReviewStatus;
use App\Enums\CertificationDecisionStatus;
use App\Enums\CompetencyResult;
use App\Enums\DecisionEligibilityStatus;
use App\Enums\DecisionStatus;
use App\Enums\DocumentStatus;
use App\Enums\FormStatus;
use App\Enums\MitraStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ScheduleApplicantStatus;
use App\Enums\ScheduleStatus;
use App\Enums\TukStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\AssessmentExecution\Services\AssessmentEvidenceService;
use App\Modules\AssessmentExecution\Services\AssessmentExecutionService;
use App\Modules\AssessmentResults\Models\AssessmentResultEvidence;
use App\Modules\AssessmentResults\Services\AssessmentResultService;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\CertificationDecisions\Models\CertificationDecisionApproval;
use App\Modules\CertificationDecisions\Models\CertificationDecisionHistory;
use App\Modules\CertificationDecisions\Models\CertificationDecisionReview;
use App\Modules\CertificationDecisions\Services\CertificateIssuanceQueryService;
use App\Modules\CertificationDecisions\Services\CertificationDecisionService;
use App\Modules\CertificationDecisions\Services\DecisionEligibilityService;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Apl01Document;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Models\DocumentVerification;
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
use App\Modules\UserManagement\Models\AssessorScheme;
use App\Support\Rbac\PermissionCatalog;
use App\Support\Rbac\RolePermissionMatrix;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class CertificationDecisionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        Storage::fake('local');
    }

    public function test_eligibility_passes_all_thirteen_checks_for_a_complete_report(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);

        $eligibility = app(DecisionEligibilityService::class)->forResult($result);

        $this->assertTrue($eligibility['eligible']);
        $this->assertSame(13, $eligibility['total']);
        $this->assertSame(13, $eligibility['passed']);
        $this->assertCount(13, $eligibility['checks']);
        $this->assertSame([], $eligibility['reasons']);

        $this->assertSame([
            'registration_verified',
            'scheme_version_valid',
            'applicant_profile_complete',
            'apl01_verified',
            'apl02_accepted',
            'documents_valid',
            'execution_completed',
            'result_exists',
            'result_submitted_reviewed',
            'recommendation_complete',
            'details_complete_evidence',
            'assessor_authorized',
            'no_conflicting_current_decision',
        ], array_column($eligibility['checks'], 'key'));

        foreach ($eligibility['checks'] as $check) {
            $this->assertSame(DecisionEligibilityStatus::Valid, $check['status'], $check['key']);
            $this->assertSame('Sesuai.', $check['message'], $check['key']);
        }
    }

    public function test_eligibility_blocks_draft_creation_when_required_checks_fail(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $eligibilityService = app(DecisionEligibilityService::class);

        $registration = $ctx['registration'];

        $registration->forceFill(['status' => RegistrationStatus::Draft])->save();
        $eligibility = $this->evaluateEligibility($result);
        $this->assertFalse($eligibility['eligible']);
        $this->assertSame(DecisionEligibilityStatus::Invalid, $this->checkStatus($eligibility, 'registration_verified'));
        $registration->forceFill(['status' => RegistrationStatus::Verified])->save();

        $registration->applicant->forceFill(['phone' => null])->save();
        $eligibility = $this->evaluateEligibility($result);
        $this->assertFalse($eligibility['eligible']);
        $this->assertSame(DecisionEligibilityStatus::Incomplete, $this->checkStatus($eligibility, 'applicant_profile_complete'));
        $registration->applicant->forceFill(['phone' => '081234567890'])->save();

        $registration->apl02Form->forceFill(['status' => Apl02Status::Draft])->save();
        $eligibility = $this->evaluateEligibility($result);
        $this->assertSame(DecisionEligibilityStatus::Incomplete, $this->checkStatus($eligibility, 'apl02_accepted'));
        $registration->apl02Form->forceFill(['status' => Apl02Status::Accepted])->save();

        $document = $registration->documents()->firstOrFail();
        $document->verifications()->latest('id')->firstOrFail()->forceFill(['status' => DocumentStatus::Invalid])->save();
        $eligibility = $this->evaluateEligibility($result);
        $this->assertSame(DecisionEligibilityStatus::Incomplete, $this->checkStatus($eligibility, 'documents_valid'));
        DocumentVerification::create([
            'apl01_document_id' => $document->id,
            'verified_by' => $ctx['admin']->id,
            'status' => DocumentStatus::Valid,
            'notes' => 'Verifikasi ulang valid.',
            'verified_at' => now(),
        ]);

        $result->execution->forceFill(['status' => AssessmentStatus::InProgress])->save();
        $eligibility = $this->evaluateEligibility($result);
        $this->assertSame(DecisionEligibilityStatus::Incomplete, $this->checkStatus($eligibility, 'execution_completed'));
        $result->execution->forceFill(['status' => AssessmentStatus::Completed])->save();

        AssessorScheme::query()
            ->where('assessor_id', $ctx['assessor']->id)
            ->update(['expires_at' => now()->subDay()->toDateString()]);
        $eligibility = $this->evaluateEligibility($result);
        $this->assertSame(DecisionEligibilityStatus::Invalid, $this->checkStatus($eligibility, 'assessor_authorized'));
        AssessorScheme::query()
            ->where('assessor_id', $ctx['assessor']->id)
            ->update(['expires_at' => now()->addYear()->toDateString()]);

        AssessmentResultEvidence::query()->delete();
        $eligibility = $eligibilityService->forResult($result->refresh());
        $this->assertFalse($eligibility['eligible']);
        $this->assertSame(DecisionEligibilityStatus::Incomplete, $this->checkStatus($eligibility, 'details_complete_evidence'));

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.store'), ['assessment_result_id' => $result->id])
            ->assertSessionHasErrors('eligibility');

        $this->assertSame(0, CertificationDecision::query()->count());
    }

    public function test_draft_is_created_manually_from_eligible_result_with_history_and_audit(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);

        $this->assertSame(0, CertificationDecision::query()->count());
        $this->assertSame(0, Certificate::query()->count());

        $response = $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.store'), [
                'assessment_result_id' => $result->id,
                'decision_notes' => 'Catatan keputusan manual.',
                'notes' => 'Catatan administratif.',
            ]);

        $decision = CertificationDecision::query()->firstOrFail();
        $response->assertRedirect(route('certification-decisions.show', $decision));

        $this->assertSame(CertificationDecisionStatus::Draft, $decision->decision_status);
        $this->assertSame(DecisionStatus::Pending, $decision->status);
        $this->assertSame(1, $decision->version_number);
        $this->assertTrue($decision->is_current);
        $this->assertMatchesRegularExpression('/^KEP-\d{8}-\d{4}$/', (string) $decision->decision_number);
        $this->assertSame($result->id, $decision->assessment_result_id);
        $this->assertSame($ctx['registration']->id, $decision->registration_id);
        $this->assertSame($result->assessment_execution_id, $decision->assessment_execution_id);
        $this->assertSame($ctx['mitra']->id, $decision->mitra_id);
        $this->assertSame($ctx['tuk']->id, $decision->tuk_id);
        $this->assertSame(AssessorRecommendationStatus::Competent, $decision->assessor_recommendation);
        $this->assertSame($ctx['admin']->id, $decision->created_by);
        $this->assertSame('Catatan keputusan manual.', $decision->decision_notes);

        $snapshot = $decision->metadata['eligibility'] ?? [];
        $this->assertTrue($snapshot['eligible'] ?? false);
        $this->assertSame(13, $snapshot['passed'] ?? null);
        $this->assertSame(13, $snapshot['total'] ?? null);
        $this->assertCount(13, $snapshot['checks'] ?? []);
        $this->assertSame('valid', $snapshot['checks'][0]['status'] ?? null);
        $this->assertSame($result->result_number, $decision->metadata['result_number'] ?? null);

        $this->assertDatabaseHas('certification_decision_histories', [
            'certification_decision_id' => $decision->id,
            'action' => 'created',
            'previous_status' => null,
            'new_status' => CertificationDecisionStatus::Draft->value,
            'changed_by' => $ctx['admin']->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'certification_decision.created',
            'user_id' => $ctx['admin']->id,
            'entity_id' => $decision->id,
        ]);

        $this->assertSame(0, Certificate::query()->count());
        $this->assertSame(0, Certificate::query()->where('registration_id', $ctx['registration']->id)->count());
    }

    public function test_duplicate_active_decision_is_prevented_and_version_numbering_continues_after_cancellation(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $first = $this->createDecisionFromResult($result, $ctx['admin']);

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.store'), ['assessment_result_id' => $result->id])
            ->assertSessionHasErrors('eligibility');

        $this->assertSame(1, CertificationDecision::query()->count());

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.cancel', $first), [
                'reason' => 'Dibatalkan karena pendaftaran salah input.',
            ])
            ->assertRedirect();

        $first->refresh();
        $this->assertSame(CertificationDecisionStatus::Cancelled, $first->decision_status);
        $this->assertFalse($first->is_current);

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.store'), [
                'assessment_result_id' => $result->id,
                'decision_notes' => 'Draf baru setelah pembatalan.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $second = CertificationDecision::query()->whereKeyNot($first->id)->firstOrFail();
        $this->assertSame(2, $second->version_number);
        $this->assertTrue($second->is_current);
        $this->assertSame(CertificationDecisionStatus::Draft, $second->decision_status);
        $this->assertNotSame($first->decision_number, $second->decision_number);
        $this->assertSame(2, CertificationDecision::query()->where('registration_id', $ctx['registration']->id)->count());
    }

    public function test_assignment_requires_an_eligible_independent_decider_and_moves_to_pending_review(): void
    {
        config(['sim_serti.certification_decision_decider_roles' => ['direktur', 'superadmin']]);

        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $creator = $this->superadmin();
        $decision = $this->createDecisionFromResult($result, $creator);

        $this->assertSame(CertificationDecisionStatus::Draft, $decision->decision_status);

        // Bukan role pengambil keputusan (meski kreator draf).
        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.assign', $decision), ['decider_id' => $ctx['admin']->id])
            ->assertSessionHasErrors('assigned_decider_id');

        // Pengguna tidak aktif.
        $inactiveDirector = User::factory()->withRole(UserRole::Direktur)->create(['is_active' => false]);
        $this->actingAs($creator)
            ->post(route('certification-decisions.assign', $decision), ['decider_id' => $inactiveDirector->id])
            ->assertSessionHasErrors('assigned_decider_id');

        // Kreator draf tidak boleh menugaskan dirinya sendiri (independensi).
        $this->actingAs($creator)
            ->post(route('certification-decisions.assign', $decision), ['decider_id' => $creator->id])
            ->assertSessionHasErrors('assigned_decider_id');

        $this->assertSame(CertificationDecisionStatus::Draft, $decision->refresh()->decision_status);
        $this->assertNull($decision->assigned_decider_id);

        $director = $this->director();
        $this->actingAs($creator)
            ->post(route('certification-decisions.assign', $decision), [
                'decider_id' => $director->id,
                'notes' => 'Ditugaskan kepada direktur.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $decision->refresh();
        $this->assertSame(CertificationDecisionStatus::PendingReview, $decision->decision_status);
        $this->assertSame($director->id, $decision->assigned_decider_id);
        $this->assertSame($creator->id, $decision->assigned_by);
        $this->assertNotNull($decision->assigned_at);

        $this->assertDatabaseHas('certification_decision_histories', [
            'certification_decision_id' => $decision->id,
            'action' => 'assigned',
            'previous_status' => CertificationDecisionStatus::Draft->value,
            'new_status' => CertificationDecisionStatus::PendingReview->value,
            'changed_by' => $creator->id,
        ]);
        $audit = AuditLog::query()
            ->where('action', 'certification_decision.assigned')
            ->where('entity_id', $decision->id)
            ->firstOrFail();
        $this->assertSame($director->id, $audit->new_values['assigned_decider_id'] ?? null);
    }

    public function test_full_workflow_assign_start_review_approve_and_decide_competent(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $director = $this->director();
        $superadmin = $this->superadmin();

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.store'), ['assessment_result_id' => $result->id])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $decision = CertificationDecision::query()->firstOrFail();

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.assign', $decision), ['decider_id' => $director->id])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertSame(CertificationDecisionStatus::PendingReview, $decision->refresh()->decision_status);

        $this->actingAs($director)
            ->post(route('certification-decisions.review.start', $decision), ['notes' => 'Review dimulai oleh direktur.'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $decision->refresh();
        $this->assertSame(CertificationDecisionStatus::UnderReview, $decision->decision_status);
        $this->assertDatabaseHas('certification_decision_reviews', [
            'certification_decision_id' => $decision->id,
            'reviewer_id' => $director->id,
            'review_status' => CertificationDecisionReviewStatus::Pending->value,
        ]);

        $this->actingAs($superadmin)
            ->post(route('certification-decisions.review.approve', $decision), ['notes' => 'Disetujui secara independen.'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $decision->refresh();
        $this->assertSame($superadmin->id, $decision->approved_by);
        $this->assertNotNull($decision->approved_at);
        $this->assertDatabaseHas('certification_decision_approvals', [
            'certification_decision_id' => $decision->id,
            'approver_id' => $superadmin->id,
            'approval_level' => 1,
            'approval_status' => CertificationDecisionApprovalStatus::Approved->value,
        ]);

        $this->actingAs($director)
            ->post(route('certification-decisions.decide', $decision), [
                'decision_status' => CertificationDecisionStatus::Competent->value,
                'decision_reason' => 'Seluruh KUK kompeten dan bukti memadai untuk keputusan.',
                'decision_notes' => 'Catatan keputusan final.',
                'effective_date' => now()->toDateString(),
                'expiry_date' => now()->addYears(3)->toDateString(),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $decision->refresh();
        $this->assertSame(CertificationDecisionStatus::Competent, $decision->decision_status);
        $this->assertSame(DecisionStatus::Competent, $decision->status);
        $this->assertSame($director->id, $decision->decided_by);
        $this->assertSame($director->name, $decision->decided_by_name);
        $this->assertNotNull($decision->decided_at);
        $this->assertSame($superadmin->id, $decision->approver?->id);
        $this->assertSame(AssessorRecommendationStatus::Competent, $decision->assessor_recommendation);
        $this->assertTrue($decision->isFinal());
        $this->assertTrue($decision->isCurrentFinalCompetent());

        $approvedReview = CertificationDecisionReview::query()
            ->where('certification_decision_id', $decision->id)
            ->where('review_status', CertificationDecisionReviewStatus::Approved->value)
            ->firstOrFail();
        $this->assertSame($director->id, $approvedReview->reviewer_id);

        $this->assertDatabaseHas('certification_decision_histories', [
            'certification_decision_id' => $decision->id,
            'action' => 'decided',
            'previous_status' => CertificationDecisionStatus::UnderReview->value,
            'new_status' => CertificationDecisionStatus::Competent->value,
            'changed_by' => $director->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'certification_decision.decided',
            'entity_id' => $decision->id,
            'user_id' => $director->id,
        ]);

        // Keputusan tidak menerbitkan sertifikat; Sprint 20 hanya membaca keputusan aktif yang kompeten.
        $this->assertSame(0, Certificate::query()->count());
        $this->assertSame(0, Certificate::query()->where('registration_id', $ctx['registration']->id)->count());

        $query = app(CertificateIssuanceQueryService::class);
        $this->assertSame($decision->id, $query->currentDecisionFor($ctx['registration'])?->id);
        $payload = $query->forRegistration($ctx['registration']->refresh());
        $this->assertNotNull($payload);
        $this->assertSame($decision->id, $payload['decision']->id);
        $this->assertSame(AssessorRecommendationStatus::Competent->value, $payload['recommendation']);

        $usedStatuses = CertificationDecision::query()->pluck('decision_status')->map->value->unique()->values()->all();
        $this->assertNotContains('issued', $usedStatuses);
        $this->assertSame([], array_diff($usedStatuses, CertificationDecisionStatus::values()));
    }

    public function test_decide_requires_under_review_status_assigned_decider_and_valid_reason(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $decision = $this->createDecisionFromResult($result, $ctx['admin']);
        $director = $this->director();
        $otherDirector = $this->director();

        $this->actingAs($director)
            ->post(route('certification-decisions.decide', $decision), [
                'decision_status' => CertificationDecisionStatus::Competent->value,
                'decision_reason' => 'Mencoba menetapkan dari status draf.',
            ])
            ->assertForbidden();

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.assign', $decision), ['decider_id' => $director->id])
            ->assertSessionHasNoErrors();

        $this->actingAs($director)
            ->post(route('certification-decisions.decide', $decision), [
                'decision_status' => CertificationDecisionStatus::Competent->value,
                'decision_reason' => 'Mencoba menetapkan sebelum review dimulai.',
            ])
            ->assertForbidden();

        $this->actingAs($director)
            ->post(route('certification-decisions.review.start', $decision))
            ->assertSessionHasNoErrors();

        $this->actingAs($otherDirector)
            ->post(route('certification-decisions.decide', $decision), [
                'decision_status' => CertificationDecisionStatus::Competent->value,
                'decision_reason' => 'Direktur lain mencoba menetapkan keputusan.',
            ])
            ->assertForbidden();

        $this->actingAs($director)
            ->post(route('certification-decisions.decide', $decision), [
                'decision_status' => CertificationDecisionStatus::NotYetCompetent->value,
                'decision_reason' => 'pendek',
            ])
            ->assertSessionHasErrors('decision_reason');

        $this->actingAs($director)
            ->post(route('certification-decisions.decide', $decision), [
                'decision_status' => 'bukan-status-final',
                'decision_reason' => 'Alasan keputusan yang cukup panjang.',
            ])
            ->assertSessionHasErrors('decision_status');

        $this->assertSame(CertificationDecisionStatus::UnderReview, $decision->refresh()->decision_status);

        $this->actingAs($director)
            ->post(route('certification-decisions.decide', $decision), [
                'decision_status' => CertificationDecisionStatus::NotYetCompetent->value,
                'decision_reason' => 'Masih ada KUK yang belum memenuhi standar kompetensi.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $decision->refresh();
        $this->assertSame(CertificationDecisionStatus::NotYetCompetent, $decision->decision_status);
        $this->assertSame(DecisionStatus::NotYetCompetent, $decision->status);
        $this->assertSame('Masih ada KUK yang belum memenuhi standar kompetensi.', $decision->decision_reason);
        $this->assertSame(0, Certificate::query()->count());
    }

    public function test_second_approval_gate_blocks_final_decision_until_independent_approval(): void
    {
        config(['sim_serti.certification_decision_require_second_approval' => true]);

        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $decision = $this->createDecisionFromResult($result, $ctx['admin']);
        $director = $this->director();
        $superadmin = $this->superadmin();

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.assign', $decision), ['decider_id' => $director->id])
            ->assertSessionHasNoErrors();
        $this->actingAs($director)
            ->post(route('certification-decisions.review.start', $decision))
            ->assertSessionHasNoErrors();

        // Tanpa persetujuan independen, penetapan final ditolak.
        $this->actingAs($director)
            ->post(route('certification-decisions.decide', $decision), [
                'decision_status' => CertificationDecisionStatus::Competent->value,
                'decision_reason' => 'Mencoba menetapkan tanpa persetujuan kedua.',
            ])
            ->assertSessionHasErrors('approval');
        $this->assertSame(CertificationDecisionStatus::UnderReview, $decision->refresh()->decision_status);

        // Pengambil keputusan yang ditugaskan tidak boleh menjadi penyetuju dirinya sendiri.
        $this->actingAs($director)
            ->post(route('certification-decisions.review.approve', $decision), ['notes' => 'Menyetujui diri sendiri.'])
            ->assertSessionHasErrors('approval');
        $this->assertSame(0, CertificationDecisionApproval::query()->count());

        $this->actingAs($superadmin)
            ->post(route('certification-decisions.review.approve', $decision), ['notes' => 'Persetujuan independen.'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame(1, CertificationDecisionApproval::query()
            ->where('certification_decision_id', $decision->id)
            ->where('approval_status', CertificationDecisionApprovalStatus::Approved->value)
            ->count());

        // Persetujuan ganda ditolak.
        $secondSuperadmin = $this->superadmin();
        $this->actingAs($secondSuperadmin)
            ->post(route('certification-decisions.review.approve', $decision), ['notes' => 'Persetujuan ganda.'])
            ->assertSessionHasErrors('approval');

        $this->actingAs($director)
            ->post(route('certification-decisions.decide', $decision), [
                'decision_status' => CertificationDecisionStatus::Competent->value,
                'decision_reason' => 'Sudah ada persetujuan independen, keputusan dapat ditetapkan.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame(CertificationDecisionStatus::Competent, $decision->refresh()->decision_status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'certification_decision.approved',
            'entity_id' => $decision->id,
            'user_id' => $superadmin->id,
        ]);
    }

    public function test_return_defer_and_cancel_rules_are_recorded_in_history_and_audit(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $decision = $this->createDecisionFromResult($result, $ctx['admin']);
        $director = $this->director();

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.assign', $decision), ['decider_id' => $director->id])
            ->assertSessionHasNoErrors();

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.return', $decision), ['reason' => 'pendek'])
            ->assertSessionHasErrors('reason');

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.return', $decision), [
                'reason' => 'Catatan review perlu diperjelas sebelum penetapan.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $decision->refresh();
        $this->assertSame(CertificationDecisionStatus::Returned, $decision->decision_status);
        $this->assertDatabaseHas('certification_decision_reviews', [
            'certification_decision_id' => $decision->id,
            'review_status' => CertificationDecisionReviewStatus::Returned->value,
        ]);
        $this->assertDatabaseHas('certification_decision_histories', [
            'certification_decision_id' => $decision->id,
            'action' => 'returned',
            'previous_status' => CertificationDecisionStatus::PendingReview->value,
            'new_status' => CertificationDecisionStatus::Returned->value,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certification_decision.returned', 'entity_id' => $decision->id]);

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.assign', $decision), ['decider_id' => $director->id])
            ->assertSessionHasNoErrors();
        $this->assertSame(CertificationDecisionStatus::PendingReview, $decision->refresh()->decision_status);

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.defer', $decision), [
                'reason' => 'Menunggu kelengkapan dokumen tambahan dari asesi.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $decision->refresh();
        $this->assertSame(CertificationDecisionStatus::Deferred, $decision->decision_status);
        $this->assertDatabaseHas('certification_decision_histories', [
            'certification_decision_id' => $decision->id,
            'action' => 'deferred',
            'new_status' => CertificationDecisionStatus::Deferred->value,
        ]);

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.assign', $decision), ['decider_id' => $director->id])
            ->assertSessionHasNoErrors();

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.cancel', $decision), ['reason' => 'pendek'])
            ->assertSessionHasErrors('reason');

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.cancel', $decision), [
                'reason' => 'Pendaftaran dibatalkan sehingga keputusan tidak dilanjutkan.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $decision->refresh();
        $this->assertSame(CertificationDecisionStatus::Cancelled, $decision->decision_status);
        $this->assertSame(DecisionStatus::Cancelled, $decision->status);
        $this->assertFalse($decision->is_current);
        $this->assertNotNull($decision->revoked_at);
        $this->assertSame('Pendaftaran dibatalkan sehingga keputusan tidak dilanjutkan.', $decision->revocation_reason);
        $this->assertDatabaseHas('certification_decision_histories', [
            'certification_decision_id' => $decision->id,
            'action' => 'cancelled',
            'new_status' => CertificationDecisionStatus::Cancelled->value,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certification_decision.cancelled', 'entity_id' => $decision->id]);

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.cancel', $decision), ['reason' => 'Membatalkan untuk kedua kalinya.'])
            ->assertForbidden();

        $this->actingAs($director)
            ->post(route('certification-decisions.decide', $decision), [
                'decision_status' => CertificationDecisionStatus::Competent->value,
                'decision_reason' => 'Mencoba menetapkan keputusan yang sudah dibatalkan.',
            ])
            ->assertForbidden();

        $this->assertSame(0, Certificate::query()->count());
    }

    public function test_final_decision_is_immutable_and_cannot_be_deleted(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $decision = $this->createDecisionFromResult($result, $ctx['admin']);
        $director = $this->director();
        $final = $this->finalize($decision, $ctx['admin'], $director);
        $originalReason = $final->decision_reason;

        $this->assertTrue($final->isFinal());
        $this->assertFalse($ctx['admin']->can('update', $final));
        $this->assertFalse($ctx['admin']->can('cancel', $final));
        $this->assertFalse($ctx['admin']->can('assign', $final));
        $this->assertTrue($ctx['admin']->can('correct', $final));
        $this->assertFalse($this->director()->can('correct', $final));
        $this->assertFalse($ctx['admin']->can('defer', $final));
        $this->assertFalse($ctx['admin']->can('returnDecision', $final));
        $this->assertFalse($ctx['admin']->can('decide', $final));

        try {
            $final->forceFill(['decision_reason' => 'Mengubah isi keputusan final secara langsung.'])->save();
            $this->fail('Keputusan final seharusnya tidak dapat diubah isinya.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('immutable', $exception->getMessage());
        }

        $final->refresh();
        $this->assertSame($originalReason, $final->decision_reason);

        try {
            $final->delete();
            $this->fail('Keputusan sertifikasi seharusnya tidak dapat dihapus.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('tidak boleh dihapus', $exception->getMessage());
        }

        $this->assertDatabaseHas('certification_decisions', ['id' => $final->id, 'decision_status' => 'competent']);

        // Pembukuan koreksi tetap diizinkan tanpa mengubah isi keputusan.
        $final->refresh()->forceFill(['updated_by' => $ctx['admin']->id])->save();
        $this->assertSame($originalReason, $final->refresh()->decision_reason);
        $this->assertSame($ctx['admin']->id, $final->updated_by);
    }

    public function test_correction_creates_new_version_and_keeps_previous_decision_as_history(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $decision = $this->createDecisionFromResult($result, $ctx['admin']);
        $director = $this->director();
        $v1 = $this->finalize($decision, $ctx['admin'], $director);

        $query = app(CertificateIssuanceQueryService::class);
        $this->assertSame($v1->id, $query->currentDecisionFor($ctx['registration'])?->id);

        $this->actingAs($director)
            ->post(route('certification-decisions.correct', $v1), ['reason' => 'Direktur tidak berwenang mengoreksi.'])
            ->assertForbidden();

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.correct', $v1), ['reason' => 'pendek'])
            ->assertSessionHasErrors('reason');

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.correct', $v1), [
                'reason' => 'Koreksi tanggal berlaku karena kekeliruan administrasi.',
                'decision_notes' => 'Catatan versi koreksi.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $v2 = CertificationDecision::query()->whereKeyNot($v1->id)->firstOrFail();
        $this->assertSame(2, $v2->version_number);
        $this->assertSame(CertificationDecisionStatus::Draft, $v2->decision_status);
        $this->assertTrue($v2->is_current);
        $this->assertSame($v1->id, $v2->supersedes_decision_id);
        $this->assertSame($ctx['admin']->id, $v2->created_by);
        $this->assertNotSame($v1->decision_number, $v2->decision_number);
        $this->assertSame($v1->id, $v2->metadata['correction_of'] ?? null);
        $this->assertSame('Koreksi tanggal berlaku karena kekeliruan administrasi.', $v2->metadata['correction_reason'] ?? null);

        $v1->refresh();
        $this->assertFalse($v1->is_current);
        $this->assertSame($v2->id, $v1->superseded_by_decision_id);
        $this->assertSame(CertificationDecisionStatus::Competent, $v1->decision_status);
        $this->assertSame(DecisionStatus::Competent, $v1->status);

        $this->assertDatabaseHas('certification_decision_histories', [
            'certification_decision_id' => $v1->id,
            'action' => 'superseded',
        ]);
        $this->assertDatabaseHas('certification_decision_histories', [
            'certification_decision_id' => $v2->id,
            'action' => 'correction_created',
            'new_status' => CertificationDecisionStatus::Draft->value,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certification_decision.corrected', 'entity_id' => $v1->id]);

        // Versi draf koreksi belum boleh dipakai untuk penerbitan sertifikat.
        $this->assertNull($query->currentDecisionFor($ctx['registration']));

        $eligibility = app(DecisionEligibilityService::class)->forDecision($v2);
        $this->assertTrue($eligibility['eligible']);
        $this->assertSame(13, $eligibility['passed']);

        $v2Final = $this->finalize($v2, $ctx['admin'], $director);
        $this->assertSame(2, $v2Final->version_number);
        $this->assertSame(CertificationDecisionStatus::Competent, $v2Final->decision_status);
        $this->assertSame($v2Final->id, $query->currentDecisionFor($ctx['registration'])?->id);
        $this->assertSame(CertificationDecisionStatus::Competent, $v1->refresh()->decision_status);
        $this->assertSame(2, CertificationDecision::query()->where('registration_id', $ctx['registration']->id)->count());
        $this->assertSame(0, Certificate::query()->count());
    }

    public function test_certificate_issuance_query_never_returns_non_final_or_non_competent_decisions(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $query = app(CertificateIssuanceQueryService::class);

        $this->assertSame(0, Certificate::query()->count());
        $this->assertNull($query->currentDecisionFor($ctx['registration']));
        $this->assertNull($query->forRegistration($ctx['registration']));

        $decision = $this->createDecisionFromResult($result, $ctx['admin']);
        $this->assertNull($query->currentDecisionFor($ctx['registration']));
        $this->assertNull($query->forRegistration($ctx['registration']->refresh()));

        $director = $this->director();
        $final = $this->finalize($decision, $ctx['admin'], $director, CertificationDecisionStatus::NotYetCompetent->value);

        $this->assertSame(CertificationDecisionStatus::NotYetCompetent, $final->decision_status);
        $this->assertSame(AssessorRecommendationStatus::Competent, $final->assessor_recommendation);
        $this->assertNull($query->currentDecisionFor($ctx['registration']));
        $this->assertNull($query->forRegistration($ctx['registration']->refresh()));
        $this->assertSame($result->id, $query->latestResultFor($ctx['registration']->refresh())?->id);
        $this->assertSame(0, Certificate::query()->count());
    }

    public function test_pdf_and_preview_carry_draft_internal_label_and_record_document_hash(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $decision = $this->createDecisionFromResult($result, $ctx['admin']);

        $preview = $this->actingAs($ctx['admin'])->get(route('certification-decisions.print', $decision));
        $preview->assertOk()
            ->assertSee('DRAFT INTERNAL')
            ->assertSee('Bukan formulir resmi BNSP')
            ->assertSee('Template internal v1.0')
            ->assertSee('Tanda tangan tidak dipalsukan')
            ->assertSee($decision->decision_number);

        $pdf = $this->actingAs($ctx['admin'])->get(route('certification-decisions.pdf', $decision));
        $pdf->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $cacheControl = (string) $pdf->headers->get('cache-control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringStartsWith('%PDF', (string) $pdf->getContent());

        $decision->refresh();
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $decision->document_hash);
        $this->assertSame('1.0', $decision->document_template_version);
        $this->assertNotNull($decision->document_generated_at);
        $this->assertDatabaseHas('certification_decision_histories', [
            'certification_decision_id' => $decision->id,
            'action' => 'document_generated',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'certification_decision.document_generated',
            'entity_id' => $decision->id,
        ]);

        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $ctx['registration']->applicant->forceFill(['user_id' => $asesi->id])->save();
        $this->actingAs($asesi)->get(route('certification-decisions.print', $decision))->assertForbidden();
        $this->actingAs($asesi)->get(route('certification-decisions.pdf', $decision))->assertForbidden();

        $otherMitra = Mitra::factory()->create(['status' => MitraStatus::Active, 'is_active' => true]);
        $otherMitraAdmin = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $otherMitra->id]);
        $this->actingAs($otherMitraAdmin)->get(route('certification-decisions.pdf', $decision))->assertForbidden();

        $director = $this->director();
        $final = $this->finalize($decision, $ctx['admin'], $director);
        $hashBefore = $final->document_hash;
        $generatedAtBefore = $final->document_generated_at;

        $finalPdf = $this->actingAs($ctx['admin'])->get(route('certification-decisions.pdf', $final));
        $finalPdf->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $final->refresh();
        $this->assertSame($hashBefore, $final->document_hash);
        $this->assertEquals($generatedAtBefore, $final->document_generated_at);
        $this->assertSame(2, CertificationDecisionHistory::query()
            ->where('certification_decision_id', $final->id)
            ->where('action', 'document_generated')
            ->count());
    }

    public function test_attachments_are_private_scoped_and_support_upload_download_and_delete(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $decision = $this->createDecisionFromResult($result, $ctx['admin']);
        $director = $this->director();

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.attachments.store', $decision), [
                'file' => UploadedFile::fake()->create('skrip.exe', 10, 'application/x-msdownload'),
            ])
            ->assertSessionHasErrors('file');
        $this->assertSame(0, FileAttachment::query()->count());

        $this->actingAs($director)
            ->post(route('certification-decisions.attachments.store', $decision), [
                'file' => UploadedFile::fake()->create('bukti.pdf', 120, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.attachments.store', $decision), [
                'file' => UploadedFile::fake()->create('bukti-pendukung.pdf', 120, 'application/pdf'),
                'title' => 'Bukti Pendukung',
                'notes' => 'Dokumen pendukung keputusan.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $attachment = FileAttachment::query()->firstOrFail();
        $this->assertSame($decision->getMorphClass(), $attachment->attachable_type);
        $this->assertSame($decision->id, $attachment->attachable_id);
        $this->assertSame('decision_support', $attachment->category);
        $this->assertSame('local', $attachment->disk);
        $this->assertTrue($attachment->is_private);
        $this->assertSame('bukti-pendukung.pdf', $attachment->original_name);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $attachment->checksum);
        $this->assertSame($ctx['admin']->id, $attachment->uploaded_by);
        $this->assertSame('Bukti Pendukung', $attachment->metadata['title'] ?? null);
        Storage::disk('local')->assertExists($attachment->path);
        $this->assertDatabaseHas('certification_decision_histories', [
            'certification_decision_id' => $decision->id,
            'action' => 'attachment_uploaded',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'certification_decision.attachment_uploaded',
            'entity_id' => $decision->id,
        ]);

        $download = $this->actingAs($ctx['admin'])
            ->get(route('certification-decisions.attachments.download', [$decision, $attachment]));
        $download->assertOk();
        $this->assertStringContainsString('bukti-pendukung.pdf', (string) $download->headers->get('content-disposition'));

        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $ctx['registration']->applicant->forceFill(['user_id' => $asesi->id])->save();
        $this->actingAs($asesi)
            ->get(route('certification-decisions.attachments.download', [$decision, $attachment]))
            ->assertForbidden();

        $otherMitra = Mitra::factory()->create(['status' => MitraStatus::Active, 'is_active' => true]);
        $otherMitraAdmin = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $otherMitra->id]);
        $this->actingAs($otherMitraAdmin)
            ->get(route('certification-decisions.attachments.download', [$decision, $attachment]))
            ->assertForbidden();

        // Batalkan draf lama agar dapat membuat keputusan kedua untuk menguji proteksi lintas keputusan.
        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.cancel', $decision), [
                'reason' => 'Dibatalkan untuk menguji isolasi lampiran antar keputusan.',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.store'), ['assessment_result_id' => $result->id])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $secondDecision = CertificationDecision::query()->whereKeyNot($decision->id)->firstOrFail();

        $this->actingAs($ctx['admin'])
            ->get(route('certification-decisions.attachments.download', [$secondDecision, $attachment]))
            ->assertNotFound();

        $this->actingAs($ctx['admin'])
            ->delete(route('certification-decisions.attachments.destroy', [$secondDecision, $attachment]))
            ->assertSessionHasErrors('attachment');
        $this->assertDatabaseHas('file_attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertExists($attachment->path);

        $this->actingAs($ctx['admin'])
            ->delete(route('certification-decisions.attachments.destroy', [$decision, $attachment]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseMissing('file_attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($attachment->path);
        $this->assertDatabaseHas('certification_decision_histories', [
            'certification_decision_id' => $decision->id,
            'action' => 'attachment_deleted',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'certification_decision.attachment_deleted',
            'entity_id' => $decision->id,
        ]);
    }

    public function test_asesi_only_sees_own_decision_without_internal_notes_history_reviews_or_attachments(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $decision = $this->createDecisionFromResult($result, $ctx['admin'], [
            'decision_notes' => 'CATATAN-INTERNAL-RAHASIA-123',
            'notes' => 'Catatan administratif terbuka.',
        ]);
        $director = $this->director();
        $superadmin = $this->superadmin();

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.assign', $decision), [
                'decider_id' => $director->id,
                'notes' => 'CATATAN-PENUGASAN-INTERNAL',
            ])
            ->assertSessionHasNoErrors();
        $this->actingAs($director)
            ->post(route('certification-decisions.review.start', $decision), ['notes' => 'CATATAN-REVIEW-INTERNAL-456'])
            ->assertSessionHasNoErrors();
        $this->actingAs($superadmin)
            ->post(route('certification-decisions.review.approve', $decision), ['notes' => 'CATATAN-APPROVAL-INTERNAL-789'])
            ->assertSessionHasNoErrors();
        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.attachments.store', $decision), [
                'file' => UploadedFile::fake()->create('lampiran-rahasia.pdf', 20, 'application/pdf'),
                'title' => 'LAMPIRAN-RAHASIA-000',
            ])
            ->assertSessionHasNoErrors();
        $attachment = FileAttachment::query()->firstOrFail();

        $decision->refresh()->forceFill(['decision_reason' => 'ALASAN-RAHASIA-INTERNAL'])->save();

        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $ctx['registration']->applicant->forceFill(['user_id' => $asesi->id])->save();

        $this->actingAs($asesi)
            ->get(route('certification-decisions.index'))
            ->assertOk()
            ->assertSee($decision->decision_number);

        $show = $this->actingAs($asesi)
            ->get(route('certification-decisions.show', $decision));
        $show->assertOk()
            ->assertSee($decision->decision_number)
            ->assertSee('Sedang Direview')
            ->assertSee('Catatan administratif terbuka.')
            ->assertDontSee('CATATAN-INTERNAL-RAHASIA-123')
            ->assertDontSee('ALASAN-RAHASIA-INTERNAL')
            ->assertDontSee('CATATAN-PENUGASAN-INTERNAL')
            ->assertDontSee('CATATAN-REVIEW-INTERNAL-456')
            ->assertDontSee('CATATAN-APPROVAL-INTERNAL-789')
            ->assertDontSee('LAMPIRAN-RAHASIA-000')
            ->assertDontSee('lampiran-rahasia.pdf')
            ->assertDontSee('Catatan Keputusan (internal)')
            ->assertDontSee('Alasan Keputusan / Pengembalian / Pembatalan (internal)')
            ->assertDontSee('Riwayat Perubahan')
            ->assertDontSee('Riwayat Review')
            ->assertDontSee('Riwayat Persetujuan')
            ->assertDontSee('Lampiran Pendukung')
            ->assertDontSee('Pemeriksaan Kelayakan (')
            ->assertDontSee('Pratinjau');

        $this->actingAs($asesi)->get(route('certification-decisions.print', $decision))->assertForbidden();
        $this->actingAs($asesi)->get(route('certification-decisions.pdf', $decision))->assertForbidden();
        $this->actingAs($asesi)
            ->get(route('certification-decisions.attachments.download', [$decision, $attachment]))
            ->assertForbidden();

        $otherAsesi = User::factory()->withRole(UserRole::Asesi)->create();
        $this->actingAs($otherAsesi)
            ->get(route('certification-decisions.index'))
            ->assertOk()
            ->assertDontSee($decision->decision_number);
        $this->actingAs($otherAsesi)
            ->get(route('certification-decisions.show', $decision))
            ->assertForbidden();
    }

    public function test_mitra_tuk_and_asesor_data_scoping_prevents_idor(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $decision = $this->createDecisionFromResult($result, $ctx['admin']);

        $sameMitraAdmin = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $ctx['mitra']->id]);
        $this->actingAs($sameMitraAdmin)->get(route('certification-decisions.show', $decision))->assertOk();
        $this->actingAs($sameMitraAdmin)->get(route('certification-decisions.index'))
            ->assertOk()->assertSee($decision->decision_number);
        $this->actingAs($sameMitraAdmin)->get(route('certification-decisions.print', $decision))->assertOk();

        $otherMitra = Mitra::factory()->create(['status' => MitraStatus::Active, 'is_active' => true]);
        $otherMitraAdmin = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $otherMitra->id]);
        $this->actingAs($otherMitraAdmin)->get(route('certification-decisions.show', $decision))->assertForbidden();
        $this->actingAs($otherMitraAdmin)->get(route('certification-decisions.print', $decision))->assertForbidden();
        $this->actingAs($otherMitraAdmin)->get(route('certification-decisions.index'))
            ->assertOk()->assertDontSee($decision->decision_number);

        $sameTukAdmin = User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $ctx['tuk']->id]);
        $this->actingAs($sameTukAdmin)->get(route('certification-decisions.show', $decision))->assertOk();
        $this->actingAs($sameTukAdmin)->get(route('certification-decisions.index'))
            ->assertOk()->assertSee($decision->decision_number);

        $otherTuk = Tuk::factory()->create([
            'mitra_id' => $otherMitra->id,
            'status' => TukStatus::Active,
            'is_active' => true,
        ]);
        $otherTukAdmin = User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $otherTuk->id]);
        $this->actingAs($otherTukAdmin)->get(route('certification-decisions.show', $decision))->assertForbidden();
        $this->actingAs($otherTukAdmin)->get(route('certification-decisions.index'))
            ->assertOk()->assertDontSee($decision->decision_number);

        $assignedAssessorUser = $ctx['assessorUser'];
        $this->actingAs($assignedAssessorUser)->get(route('certification-decisions.show', $decision))->assertOk();
        $this->actingAs($assignedAssessorUser)->get(route('certification-decisions.index'))
            ->assertOk()->assertSee($decision->decision_number);
        $this->actingAs($assignedAssessorUser)->get(route('certification-decisions.print', $decision))->assertForbidden();

        $otherAssessor = $this->assessorFrom($ctx['mitra'], $ctx['tuk'], $ctx['scheme']);
        $this->actingAs($otherAssessor['user'])->get(route('certification-decisions.show', $decision))->assertForbidden();
        $this->actingAs($otherAssessor['user'])->get(route('certification-decisions.index'))
            ->assertOk()->assertDontSee($decision->decision_number);

        $this->actingAs($otherMitraAdmin)
            ->post(route('certification-decisions.assign', $decision), ['decider_id' => $this->director()->id])
            ->assertForbidden();
        $this->actingAs($otherMitraAdmin)
            ->post(route('certification-decisions.review.approve', $decision))
            ->assertForbidden();
    }

    public function test_rbac_separation_prevents_admin_lsp_from_reviewing_or_deciding(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $decision = $this->createDecisionFromResult($result, $ctx['admin']);
        $director = $this->director();
        $superadmin = $this->superadmin();
        $asesi = User::factory()->withRole(UserRole::Asesi)->create();

        $this->assertCount(count(PermissionCatalog::all()), PermissionCatalog::all());
        $this->assertDatabaseCount('permissions', count(PermissionCatalog::all()));

        $adminLspPermissions = RolePermissionMatrix::forRole(UserRole::AdminLsp->value);
        $this->assertContains('certification-decision.assign', $adminLspPermissions);
        $this->assertNotContains('certification-decision.review', $adminLspPermissions);
        $this->assertNotContains('certification-decision.decide', $adminLspPermissions);
        $directorPermissions = RolePermissionMatrix::forRole(UserRole::Direktur->value);
        $this->assertContains('certification-decision.review', $directorPermissions);
        $this->assertContains('certification-decision.decide', $directorPermissions);
        $this->assertNotContains('certification-decision.create', $directorPermissions);
        $this->assertNotContains('certification-decision.assign', $directorPermissions);

        $this->assertFalse($ctx['admin']->can('certification-decision.review'));
        $this->assertFalse($ctx['admin']->can('certification-decision.decide'));
        $this->assertTrue($ctx['admin']->can('certification-decision.assign'));
        $this->assertTrue($director->can('certification-decision.review'));
        $this->assertTrue($director->can('certification-decision.decide'));
        $this->assertFalse($director->can('certification-decision.create'));
        $this->assertFalse($director->can('certification-decision.assign'));
        $this->assertFalse($director->can('certification-decision.correct'));
        $this->assertFalse($director->can('certification-decision.manage-documents'));
        $this->assertTrue($superadmin->can('certification-decision.view'));
        $this->assertTrue($superadmin->can('certification-decision.review'));
        $this->assertTrue($superadmin->can('certification-decision.decide'));
        $this->assertTrue($superadmin->can('certification-decision.create'));

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.assign', $decision), ['decider_id' => $director->id])
            ->assertSessionHasNoErrors();

        // Admin LSP dapat menugaskan tetapi tidak dapat memulai review, menyetujui, atau menetapkan.
        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.review.start', $decision))
            ->assertForbidden();
        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.review.approve', $decision))
            ->assertForbidden();
        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.decide', $decision), [
                'decision_status' => CertificationDecisionStatus::Competent->value,
                'decision_reason' => 'Admin LSP mencoba menetapkan keputusan final.',
            ])
            ->assertForbidden();
        $this->assertSame(CertificationDecisionStatus::PendingReview, $decision->refresh()->decision_status);

        // Direktur tidak dapat membuat draf, menugaskan, membatalkan, atau mengunggah lampiran.
        $this->actingAs($director)
            ->post(route('certification-decisions.store'), ['assessment_result_id' => $result->id])
            ->assertForbidden();
        $this->actingAs($director)
            ->post(route('certification-decisions.assign', $decision), ['decider_id' => $director->id])
            ->assertForbidden();
        $this->actingAs($director)
            ->post(route('certification-decisions.cancel', $decision), ['reason' => 'Direktur mencoba membatalkan keputusan.'])
            ->assertForbidden();
        $this->actingAs($director)
            ->post(route('certification-decisions.attachments.store', $decision), [
                'file' => UploadedFile::fake()->create('lampiran.pdf', 20, 'application/pdf'),
            ])
            ->assertForbidden();

        // Asesi dan mitra tidak dapat membuat draf keputusan.
        $mitra = Mitra::factory()->create(['status' => MitraStatus::Active, 'is_active' => true]);
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $mitra->id]);
        $this->actingAs($asesi)
            ->post(route('certification-decisions.store'), ['assessment_result_id' => $result->id])
            ->assertForbidden();
        $this->actingAs($adminMitra)
            ->post(route('certification-decisions.store'), ['assessment_result_id' => $result->id])
            ->assertForbidden();
    }

    public function test_index_create_and_export_respect_filters_scope_and_permissions(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $director = $this->director();

        $this->actingAs($ctx['admin'])
            ->get(route('certification-decisions.create'))
            ->assertOk()
            ->assertSee($result->result_number);
        $this->actingAs($ctx['admin'])
            ->get(route('certification-decisions.create', ['assessment_result_id' => $result->id]))
            ->assertOk()
            ->assertSee('13/13 pemeriksaan valid')
            ->assertSee($result->result_number);
        $this->actingAs($director)->get(route('certification-decisions.create'))->assertForbidden();

        $decision = $this->createDecisionFromResult($result, $ctx['admin'], [
            'decision_notes' => 'Catatan untuk pengujian indeks.',
        ]);

        $this->actingAs($ctx['admin'])->get(route('certification-decisions.index'))
            ->assertOk()
            ->assertSee($decision->decision_number)
            ->assertSee('Draf');

        $this->actingAs($ctx['admin'])
            ->get(route('certification-decisions.index', ['status' => CertificationDecisionStatus::Draft->value]))
            ->assertOk()->assertSee($decision->decision_number);
        $this->actingAs($ctx['admin'])
            ->get(route('certification-decisions.index', ['status' => CertificationDecisionStatus::Competent->value]))
            ->assertOk()->assertDontSee($decision->decision_number);
        $this->actingAs($ctx['admin'])
            ->get(route('certification-decisions.index', ['recommendation' => AssessorRecommendationStatus::NotYetCompetent->value]))
            ->assertOk()->assertDontSee($decision->decision_number);
        $this->actingAs($ctx['admin'])
            ->get(route('certification-decisions.index', ['scheme_id' => $ctx['scheme']->id, 'tuk_id' => $ctx['tuk']->id]))
            ->assertOk()->assertSee($decision->decision_number);
        $this->actingAs($ctx['admin'])
            ->get(route('certification-decisions.index', ['search' => $decision->decision_number]))
            ->assertOk()->assertSee($decision->decision_number);
        $this->actingAs($ctx['admin'])
            ->get(route('certification-decisions.index', ['search' => 'tidak-ada-yang-cocok-xyz']))
            ->assertOk()->assertDontSee($decision->decision_number);

        $export = $this->actingAs($ctx['admin'])->get(route('certification-decisions.export'));
        $export->assertOk();
        $this->assertStringContainsString('text/csv', (string) $export->headers->get('content-type'));
        $cacheControl = (string) $export->headers->get('cache-control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
        $csv = $export->streamedContent();
        $this->assertStringContainsString('Nomor Keputusan', $csv);
        $this->assertStringContainsString($decision->decision_number, $csv);

        $otherMitra = Mitra::factory()->create(['status' => MitraStatus::Active, 'is_active' => true]);
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $otherMitra->id]);
        $this->actingAs($adminMitra)->get(route('certification-decisions.export'))->assertForbidden();

        $this->actingAs($director)->get(route('certification-decisions.export'))->assertOk();

        auth()->logout();
        $this->get(route('certification-decisions.index'))->assertRedirect();
    }

    public function test_issued_status_is_never_used_and_invalid_statuses_are_rejected(): void
    {
        $this->assertNotContains('issued', DecisionStatus::values());
        $this->assertSame([
            'draft',
            'pending_review',
            'under_review',
            'returned',
            'deferred',
            'competent',
            'not_yet_competent',
            'cancelled',
        ], CertificationDecisionStatus::values());
        $this->assertNotContains('issued', CertificationDecisionStatus::values());
        $this->assertSame(['competent', 'not_yet_competent'], array_keys(CertificationDecisionStatus::finalOptions()));

        try {
            CertificationDecisionStatus::from('issued');
            $this->fail('Status issued seharusnya bukan bagian dari enum keputusan sertifikasi.');
        } catch (\ValueError) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame(['direktur', 'superadmin'], config('sim_serti.certification_decision_reviewer_roles'));
        $this->assertSame(['direktur'], config('sim_serti.certification_decision_decider_roles'));
        $this->assertSame('DRAFT INTERNAL', config('sim_serti.certification_decision_pdf_label'));
        $this->assertSame('1.0.0-sprint11a', config('sim_serti.version'));

        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $decision = $this->createDecisionFromResult($result, $ctx['admin']);
        $director = $this->director();

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.assign', $decision), ['decider_id' => $director->id])
            ->assertSessionHasNoErrors();
        $this->actingAs($director)
            ->post(route('certification-decisions.review.start', $decision))
            ->assertSessionHasNoErrors();

        $this->actingAs($director)
            ->post(route('certification-decisions.decide', $decision), [
                'decision_status' => 'issued',
                'decision_reason' => 'Mencoba memakai status issued yang tidak diizinkan.',
            ])
            ->assertSessionHasErrors('decision_status');
        $this->assertSame(CertificationDecisionStatus::UnderReview, $decision->refresh()->decision_status);

        $this->actingAs($director)
            ->post(route('certification-decisions.decide', $decision), [
                'decision_status' => CertificationDecisionStatus::Competent->value,
                'decision_reason' => 'Alasan yang sah dan cukup panjang untuk penetapan.',
            ])
            ->assertSessionHasNoErrors();

        $decision->refresh();
        $this->assertSame(CertificationDecisionStatus::Competent, $decision->decision_status);
        $this->assertSame('competent', $decision->status->value);

        $this->assertSame(0, CertificationDecision::query()->where('decision_status', 'issued')->count());
        $this->assertSame(0, CertificationDecision::query()->where('status', 'issued')->count());
        $this->assertSame([], array_diff(
            CertificationDecision::query()->pluck('decision_status')->map->value->unique()->values()->all(),
            CertificationDecisionStatus::values(),
        ));
        $this->assertSame([], array_diff(
            CertificationDecision::query()->pluck('status')->map->value->unique()->values()->all(),
            DecisionStatus::values(),
        ));
    }

    public function test_audit_trail_and_decision_history_capture_all_workflow_actions(): void
    {
        $ctx = $this->context();
        $result = $this->eligibleResult($ctx);
        $decision = $this->createDecisionFromResult($result, $ctx['admin']);
        $director = $this->director();
        $superadmin = $this->superadmin();

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.assign', $decision), ['decider_id' => $director->id])
            ->assertSessionHasNoErrors();
        $this->actingAs($director)
            ->post(route('certification-decisions.review.start', $decision), ['notes' => 'Review dimulai.'])
            ->assertSessionHasNoErrors();
        $this->actingAs($superadmin)
            ->post(route('certification-decisions.review.approve', $decision), ['notes' => 'Disetujui.'])
            ->assertSessionHasNoErrors();
        $this->actingAs($director)
            ->post(route('certification-decisions.decide', $decision), [
                'decision_status' => CertificationDecisionStatus::Competent->value,
                'decision_reason' => 'Keputusan kompeten berdasarkan bukti lengkap.',
            ])
            ->assertSessionHasNoErrors();

        $v1 = $decision->refresh();

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.correct', $v1), [
                'reason' => 'Koreksi redaksi alasan keputusan.',
            ])
            ->assertSessionHasNoErrors();
        $v2 = CertificationDecision::query()->whereKeyNot($v1->id)->firstOrFail();

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.attachments.store', $v2), [
                'file' => UploadedFile::fake()->create('lampiran-audit.pdf', 30, 'application/pdf'),
                'title' => 'Lampiran Audit',
            ])
            ->assertSessionHasNoErrors();

        app(CertificationDecisionService::class)->recordDocumentGeneration(
            $v2,
            hash('sha256', 'dokumen-audit'),
            $ctx['admin'],
            Request::create('/'),
        );

        $this->actingAs($ctx['admin'])
            ->post(route('certification-decisions.cancel', $v2), [
                'reason' => 'Draf koreksi dibatalkan karena data sudah benar.',
            ])
            ->assertSessionHasNoErrors();

        foreach ([
            'certification_decision.created',
            'certification_decision.assigned',
            'certification_decision.review_started',
            'certification_decision.approved',
            'certification_decision.decided',
            'certification_decision.corrected',
            'certification_decision.attachment_uploaded',
            'certification_decision.document_generated',
            'certification_decision.cancelled',
        ] as $action) {
            $this->assertTrue(
                AuditLog::query()->where('action', $action)->exists(),
                'Audit log tidak ditemukan untuk aksi: '.$action,
            );
        }

        $v1Actions = CertificationDecisionHistory::query()
            ->where('certification_decision_id', $v1->id)
            ->pluck('action')
            ->all();
        foreach (['created', 'assigned', 'review_started', 'approved', 'decided', 'superseded'] as $action) {
            $this->assertContains($action, $v1Actions, 'Riwayat versi 1 tidak memuat aksi: '.$action);
        }

        $v2Actions = CertificationDecisionHistory::query()
            ->where('certification_decision_id', $v2->id)
            ->pluck('action')
            ->all();
        foreach (['correction_created', 'attachment_uploaded', 'document_generated', 'cancelled'] as $action) {
            $this->assertContains($action, $v2Actions, 'Riwayat versi 2 tidak memuat aksi: '.$action);
        }

        $this->assertSame(0, CertificationDecisionHistory::query()->whereNull('changed_by')->count());
        $this->assertSame(0, CertificationDecisionHistory::query()->whereNull('changed_at')->count());
        $this->assertSame(0, AuditLog::query()
            ->where('action', 'like', 'certification_decision.%')
            ->whereNull('user_id')
            ->count());
        $this->assertSame(0, Certificate::query()->count());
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
        $tuk = Tuk::factory()->create([
            'mitra_id' => $mitra->id,
            'status' => TukStatus::Active,
            'is_active' => true,
        ]);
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

        $this->attachForms($registration, $admin);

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
    private function eligibleResult(array $ctx): AssessmentResult
    {
        $execution = app(AssessmentExecutionService::class)
            ->ensureFor($ctx['schedule'], $ctx['registration'], $ctx['admin'], Request::create('/'));

        $result = $this->completeResult($ctx, $execution);
        $execution->refresh()->forceFill(['status' => AssessmentStatus::Completed])->save();

        return $result->refresh();
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private function completeResult(array $ctx, Assessment $execution): AssessmentResult
    {
        $result = app(AssessmentResultService::class)
            ->ensureFor($execution, $ctx['assessorUser'], Request::create('/'));

        $rows = [];

        foreach ($result->details()->with('performanceCriterion')->get() as $detail) {
            $rows[] = [
                'detail_id' => $detail->id,
                'result' => CompetencyResult::Competent->value,
                'justification' => 'Bukti dan observasi menunjukkan KUK '.$detail->performanceCriterion?->code.' terpenuhi.',
                'assessment_method' => 'observation',
            ];
        }

        app(AssessmentResultService::class)
            ->saveDetails($result, $rows, $ctx['assessorUser'], Request::create('/'));

        $evidence = app(AssessmentEvidenceService::class)->create($execution, [
            'title' => 'Bukti Hasil Asesmen',
            'evidence_type' => AssessmentEvidenceType::Observation->value,
            'content' => 'Ringkasan bukti observasi.',
        ], null, $ctx['assessorUser'], Request::create('/'));

        app(AssessmentResultService::class)->linkEvidence(
            $result->refresh(),
            $result->details()->pluck('id')->all(),
            $evidence->id,
            'Bukti relevan untuk seluruh KUK yang dinilai.',
            $ctx['assessorUser'],
            Request::create('/'),
        );

        $this->actingAs($ctx['assessorUser'])
            ->post(route('assessment-results.submit', $result), [
                'recommendation' => AssessorRecommendationStatus::Competent->value,
                'summary' => 'Seluruh KUK telah dinilai berdasarkan bukti asesmen yang relevan.',
                'justification' => 'Asesor menetapkan rekomendasi berdasarkan bukti, observasi, dan ketentuan skema.',
                'special_notes' => null,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $result->refresh();
        $this->assertSame(AssessmentResultStatus::Submitted, $result->result_status);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @param  array<string, mixed>  $overrides
     */
    private function createDecisionFromResult(AssessmentResult $result, User $actor, array $overrides = []): CertificationDecision
    {
        return app(CertificationDecisionService::class)->createDraft(array_merge([
            'assessment_result_id' => $result->id,
            'decision_notes' => 'Catatan internal keputusan sertifikasi.',
            'notes' => 'Catatan administratif.',
        ], $overrides), $actor, Request::create('/'));
    }

    /**
     * @return array<string, mixed>
     */
    private function evaluateEligibility(AssessmentResult $result): array
    {
        $result = $result->fresh();
        $registration = $result->registration()->firstOrFail();
        $execution = Assessment::query()->findOrFail($result->assessment_execution_id);

        return app(DecisionEligibilityService::class)->evaluate(
            $registration,
            $execution,
            $result,
        );
    }

    /**
     * @param  array<string, mixed>  $eligibility
     */
    private function checkStatus(array $eligibility, string $key): DecisionEligibilityStatus
    {
        foreach ($eligibility['checks'] as $check) {
            if ($check['key'] === $key) {
                return $check['status'];
            }
        }

        $this->fail('Pemeriksaan kelayakan tidak ditemukan: '.$key);
    }

    private function finalize(
        CertificationDecision $decision,
        User $creator,
        User $decider,
        string $status = 'competent',
        ?User $approver = null,
    ): CertificationDecision {
        $service = app(CertificationDecisionService::class);
        $request = Request::create('/', 'POST');
        $decision = $decision->refresh();

        if ($decision->decision_status === CertificationDecisionStatus::Draft) {
            $service->assignDecider($decision, $decider, $creator, $request);
            $decision->refresh();
        }

        if ($decision->decision_status === CertificationDecisionStatus::PendingReview) {
            $service->startReview($decision, $decider, $request);
            $decision->refresh();
        }

        if ($approver) {
            $service->approve($decision, $approver, $approver, $request);
            $decision->refresh();
        }

        return $service->decide($decision, [
            'decision_status' => $status,
            'decision_reason' => 'Keputusan ditetapkan berdasarkan laporan hasil asesmen yang lengkap.',
            'decision_notes' => 'Catatan keputusan final.',
            'effective_date' => now()->toDateString(),
            'expiry_date' => now()->addYears(3)->toDateString(),
        ], $decider, $request);
    }

    private function director(): User
    {
        return User::factory()->withRole(UserRole::Direktur)->create();
    }

    private function superadmin(): User
    {
        return User::factory()->withRole(UserRole::Superadmin)->create();
    }

    private function attachForms(Registration $registration, User $verifier): void
    {
        $apl01 = Apl01Form::factory()->create([
            'registration_id' => $registration->id,
            'status' => FormStatus::Verified,
        ]);

        Apl02Form::factory()->create([
            'registration_id' => $registration->id,
            'status' => Apl02Status::Accepted,
        ]);

        $document = Apl01Document::create([
            'registration_id' => $registration->id,
            'apl01_form_id' => $apl01->id,
            'document_type' => 'identity',
            'title' => 'Dokumen Identitas',
            'file_path' => 'apl01/'.$registration->id.'/identity.pdf',
            'original_name' => 'identitas.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'checksum' => str_repeat('a', 64),
            'version' => 1,
            'is_current' => true,
            'status' => DocumentStatus::Valid,
            'uploaded_by' => $verifier->id,
        ]);

        DocumentVerification::create([
            'apl01_document_id' => $document->id,
            'verified_by' => $verifier->id,
            'status' => DocumentStatus::Valid,
            'notes' => 'Dokumen valid.',
            'verified_at' => now(),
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

        return ['user' => $user, 'assessor' => $assessor];
    }
}
