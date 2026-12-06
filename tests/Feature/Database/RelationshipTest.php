<?php

namespace Tests\Feature\Database;

use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessorRecommendation;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_mitra_and_tuk_have_one_to_one_relationship(): void
    {
        $mitra = Mitra::factory()->create();
        $tuk = Tuk::factory()->create(['mitra_id' => $mitra->id]);

        $this->assertTrue($mitra->tuk->is($tuk));
        $this->assertTrue($tuk->mitra->is($mitra));
        $this->assertSame(1, Mitra::withCount('tuk')->find($mitra->id)->tuk_count);
    }

    public function test_scheme_competency_hierarchy_relationship(): void
    {
        $scheme = Scheme::factory()->create();
        $unit = CompetencyUnit::factory()->create(['scheme_id' => $scheme->id]);
        $element = CompetencyElement::factory()->create(['competency_unit_id' => $unit->id]);
        PerformanceCriterion::factory()->create(['competency_element_id' => $element->id]);

        $this->assertSame(1, $scheme->competencyUnits()->count());
        $this->assertSame(1, $unit->elements()->count());
        $this->assertSame(1, $element->performanceCriteria()->count());
        $this->assertTrue($element->unit->is($unit));
    }

    public function test_applicant_registration_and_apl_relationships(): void
    {
        $registration = Registration::factory()->create();
        Apl01Form::factory()->create(['registration_id' => $registration->id]);
        Apl02Form::factory()->create(['registration_id' => $registration->id]);

        $registration->refresh();

        $this->assertSame(1, $registration->applicant->registrations()->count());
        $this->assertTrue($registration->scheme->is($registration->scheme));
        $this->assertNotNull($registration->apl01Form);
        $this->assertNotNull($registration->apl02Form);
    }

    public function test_schedule_has_many_applicants_and_assessors(): void
    {
        $schedule = AssessmentSchedule::factory()->create();
        $registration = Registration::factory()->create();
        $assessor = Assessor::factory()->create();

        $schedule->registrations()->attach($registration->id, [
            'applicant_id' => $registration->applicant_id,
            'status' => 'scheduled',
        ]);
        $schedule->assessors()->attach($assessor->id, [
            'role' => 'lead',
            'assigned_at' => now(),
        ]);

        $this->assertSame(1, $schedule->applicants()->count());
        $this->assertSame(1, $schedule->registrations()->count());
        $this->assertSame(1, $schedule->assessors()->count());
        $this->assertTrue($schedule->assessors->first()->is($assessor));
    }

    public function test_assessment_has_recommendation_and_results_relationship(): void
    {
        $assessment = Assessment::factory()->create();
        AssessorRecommendation::factory()->create([
            'assessment_id' => $assessment->id,
        ]);

        $assessment->refresh();

        $this->assertNotNull($assessment->recommendation);
        $this->assertSame(0, $assessment->results()->count());
        $this->assertTrue($assessment->registration->is($assessment->registration));
    }

    public function test_decision_and_certificate_relationship(): void
    {
        $decision = CertificationDecision::factory()->competent()->create();
        $certificate = Certificate::factory()->create([
            'certification_decision_id' => $decision->id,
            'registration_id' => $decision->registration_id,
            'applicant_id' => $decision->registration->applicant_id,
            'scheme_id' => $decision->registration->scheme_id,
        ]);

        $this->assertTrue($decision->certificate->is($certificate));
        $this->assertTrue($certificate->decision->is($decision));
    }

    public function test_assessor_can_have_multiple_scheme_authorities(): void
    {
        $assessor = Assessor::factory()->create();
        $schemes = Scheme::factory()->count(2)->create();

        $assessor->schemes()->attach($schemes->pluck('id')->all());

        $this->assertSame(2, $assessor->schemes()->count());
        $this->assertSame(2, $assessor->assessorSchemes()->count());
    }
}
