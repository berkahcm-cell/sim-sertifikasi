<?php

namespace Tests\Feature\Database;

use App\Models\AuditLog;
use App\Models\User;
use App\Modules\Assessment\Models\AssessorRecommendation;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class ConstraintTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_mitra_can_only_have_one_tuk(): void
    {
        $mitra = Mitra::factory()->create();
        Tuk::factory()->create(['mitra_id' => $mitra->id]);

        $this->expectException(QueryException::class);

        Tuk::factory()->create(['mitra_id' => $mitra->id]);
    }

    public function test_mitra_with_tuk_cannot_be_deleted_physically(): void
    {
        $mitra = Mitra::factory()->create();
        Tuk::factory()->create(['mitra_id' => $mitra->id]);

        $this->expectException(QueryException::class);

        $mitra->forceDelete();
    }

    public function test_registration_number_must_be_unique(): void
    {
        Registration::factory()->create(['registration_number' => 'REG-UNIQUE-001']);

        $this->expectException(QueryException::class);

        Registration::factory()->create(['registration_number' => 'REG-UNIQUE-001']);
    }

    public function test_scheme_code_must_be_unique(): void
    {
        Scheme::factory()->create(['code' => 'SKM-UNIQUE-001']);

        $this->expectException(QueryException::class);

        Scheme::factory()->create(['code' => 'SKM-UNIQUE-001']);
    }

    public function test_assessor_scheme_authority_is_unique_per_pair(): void
    {
        $assessor = Assessor::factory()->create();
        $scheme = Scheme::factory()->create();
        $assessor->schemes()->attach($scheme->id);

        $this->expectException(QueryException::class);

        $assessor->schemes()->attach($scheme->id);
    }

    public function test_registration_rejects_unknown_applicant_foreign_key(): void
    {
        $this->expectException(QueryException::class);

        Registration::factory()->create(['applicant_id' => 999999]);
    }

    public function test_certificate_cannot_be_created_from_pending_decision(): void
    {
        $decision = CertificationDecision::factory()->create();
        $registration = $decision->registration;

        $this->expectException(LogicException::class);

        Certificate::create([
            'certificate_number' => 'CERT-PENDING-001',
            'certification_decision_id' => $decision->id,
            'registration_id' => $registration->id,
            'applicant_id' => $registration->applicant_id,
            'scheme_id' => $registration->scheme_id,
        ]);
    }

    public function test_certificate_can_be_created_from_competent_decision(): void
    {
        $certificate = Certificate::factory()->create();

        $this->assertDatabaseHas('certificates', [
            'id' => $certificate->id,
            'certification_decision_id' => $certificate->certification_decision_id,
        ]);
    }

    public function test_assessment_can_only_have_one_recommendation(): void
    {
        $recommendation = AssessorRecommendation::factory()->create();

        $this->expectException(QueryException::class);

        AssessorRecommendation::factory()->create([
            'assessment_id' => $recommendation->assessment_id,
        ]);
    }

    public function test_audit_log_is_immutable(): void
    {
        $log = AuditLog::create([
            'action' => 'created',
            'summary' => 'Data pengujian.',
        ]);

        $this->expectException(LogicException::class);

        $log->update(['summary' => 'Diubah.']);
    }

    public function test_user_can_be_unlinked_from_mitra_without_deleting_user(): void
    {
        $mitra = Mitra::factory()->create();
        $user = User::factory()->create(['mitra_id' => $mitra->id]);

        $mitra->forceDelete();

        $this->assertNull($user->fresh()->mitra_id);
    }
}
