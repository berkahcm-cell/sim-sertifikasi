<?php

namespace Tests\Feature\CertificationAdministration;

use App\Enums\AssessmentInstrumentStatus;
use App\Enums\AssessmentInstrumentType;
use App\Enums\AssessmentResponseType;
use App\Enums\AttendanceStatus;
use App\Enums\CompetencyResult;
use App\Enums\CompetencyUnitStatus;
use App\Enums\ScheduleApplicantStatus;
use App\Enums\TukFacilityStatus;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionInstrument;
use App\Modules\AssessmentExecution\Models\AssessmentInstrumentItem;
use App\Modules\AssessmentExecution\Models\AssessmentInstrumentResponse;
use App\Modules\AssessmentExecution\Models\AssessmentInstrumentSection;
use App\Modules\AssessmentResults\Models\AssessmentResultDetail;
use App\Modules\Scheduling\Models\AttendanceRecord;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\SchemeManagement\Models\AssessmentInstrument;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Modules\TUKManagement\Models\TukFacility;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Reports\ReportsTestCase;

/**
 * Basis pengujian integrasi Sprint 22 addendum: administrasi asesmen dan
 * cetak dokumen. Seluruh data dibuat nyata di PostgreSQL tanpa factory
 * semu untuk relasi inti.
 */
abstract class AssessmentAdminTestCase extends ReportsTestCase
{
    protected CompetencyUnit $competencyUnit;

    protected CompetencyElement $competencyElement;

    protected PerformanceCriterion $performanceCriterion;

    protected TukFacility $tukFacility;

    protected AssessmentInstrument $observationInstrument;

    protected AssessmentInstrument $interviewInstrument;

    protected AssessmentExecutionInstrument $observationExecutionInstrument;

    protected AssessmentExecutionInstrument $interviewExecutionInstrument;

    protected AssessmentExecutionInstrument $otherInterviewExecutionInstrument;

    /** @var list<AssessmentInstrumentItem> */
    protected array $instrumentItems = [];

    protected bool $contentFixturesBuilt = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildDocumentContentFixtures();
    }

    protected function addAttendance(
        int $scheduleId,
        int $registrationId,
        AttendanceStatus $status,
        ?string $checkIn = null,
        ?string $checkOut = null,
        ?string $notes = null,
    ): AttendanceRecord {
        /** @var AttendanceRecord $record */
        $record = AttendanceRecord::query()->create([
            'assessment_schedule_id' => $scheduleId,
            'registration_id' => $registrationId,
            'status' => $status,
            'check_in_at' => $checkIn,
            'check_out_at' => $checkOut,
            'notes' => $notes,
            'recorded_by' => $this->adminTuk->getKey(),
        ]);

        return $record;
    }

    protected function addScheduleApplicant(
        int $scheduleId,
        int $registrationId,
        int $applicantId,
        ScheduleApplicantStatus $status,
    ): ScheduleApplicant {
        /** @var ScheduleApplicant $participant */
        $participant = ScheduleApplicant::query()->create([
            'assessment_schedule_id' => $scheduleId,
            'registration_id' => $registrationId,
            'applicant_id' => $applicantId,
            'status' => $status,
        ]);

        return $participant;
    }

    protected function assertPdf(TestResponse $response, string $filename): void
    {
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', 'attachment; filename="'.$filename.'"');
        $response->assertHeader('Cache-Control', 'must-revalidate, no-cache, no-store, private');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    private function buildDocumentContentFixtures(): void
    {
        if ($this->contentFixturesBuilt) {
            return;
        }
        $this->contentFixturesBuilt = true;

        $this->competencyUnit = $this->make(CompetencyUnit::class, [
            'scheme_id' => $this->scheme1->id,
            'code' => 'KU-001',
            'title' => 'Unit Kompetensi Uji',
            'description' => 'Unit kompetensi untuk pengujian dokumen administrasi.',
            'sort_order' => 1,
            'status' => CompetencyUnitStatus::Active,
            'is_active' => true,
            'created_at' => $this->ts(20),
            'updated_at' => $this->ts(20),
        ]);

        $this->competencyElement = $this->make(CompetencyElement::class, [
            'competency_unit_id' => $this->competencyUnit->id,
            'code' => 'EL-001',
            'title' => 'Elemen Uji',
            'description' => 'Elemen kompetensi untuk pengujian.',
            'sort_order' => 1,
            'created_at' => $this->ts(20),
            'updated_at' => $this->ts(20),
        ]);

        $this->performanceCriterion = $this->make(PerformanceCriterion::class, [
            'competency_element_id' => $this->competencyElement->id,
            'code' => 'KUK-001',
            'description' => 'Kriteria Unjuk Kerja Uji',
            'sort_order' => 1,
            'created_at' => $this->ts(20),
            'updated_at' => $this->ts(20),
        ]);

        $this->tukFacility = $this->make(TukFacility::class, [
            'tuk_id' => $this->tuk1->id,
            'name' => 'Ruang Uji',
            'category' => 'ruang_asesmen',
            'description' => 'Ruang asesmen utama',
            'quantity' => 2,
            'condition' => TukFacilityStatus::Good,
            'notes' => 'Fasilitas uji siap pakai',
            'created_at' => $this->ts(10),
            'updated_at' => $this->ts(10),
        ]);

        $this->observationInstrument = $this->make(AssessmentInstrument::class, [
            'scheme_id' => $this->scheme1->id,
            'scheme_version_id' => $this->schemeVersion1->id,
            'competency_unit_id' => $this->competencyUnit->id,
            'competency_element_id' => $this->competencyElement->id,
            'code' => 'INS-OBS-001',
            'title' => 'Instrumen Observasi Uji',
            'type' => AssessmentInstrumentType::Observation,
            'instrument_type' => AssessmentInstrumentType::Observation,
            'version' => '1.0',
            'status' => AssessmentInstrumentStatus::Active,
            'description' => 'Instrumen observasi praktik.',
            'method' => 'observasi',
            'instructions' => 'Lakukan observasi sesuai langkah.',
            'sort_order' => 1,
            'is_active' => true,
            'created_at' => $this->ts(20),
            'updated_at' => $this->ts(20),
        ]);

        $this->interviewInstrument = $this->make(AssessmentInstrument::class, [
            'scheme_id' => $this->scheme1->id,
            'scheme_version_id' => $this->schemeVersion1->id,
            'competency_unit_id' => $this->competencyUnit->id,
            'competency_element_id' => $this->competencyElement->id,
            'code' => 'INS-INT-001',
            'title' => 'Instrumen Wawancara Uji',
            'type' => AssessmentInstrumentType::Interview,
            'instrument_type' => AssessmentInstrumentType::Interview,
            'version' => '1.0',
            'status' => AssessmentInstrumentStatus::Active,
            'description' => 'Instrumen wawancara.',
            'method' => 'wawancara',
            'instructions' => 'Ajukan pertanyaan wawancara.',
            'sort_order' => 2,
            'is_active' => true,
            'created_at' => $this->ts(20),
            'updated_at' => $this->ts(20),
        ]);

        $obsSection = $this->make(AssessmentInstrumentSection::class, [
            'assessment_instrument_id' => $this->observationInstrument->id,
            'title' => 'Langkah Observasi',
            'sequence' => 1,
            'is_required' => true,
            'created_at' => $this->ts(20),
            'updated_at' => $this->ts(20),
        ]);
        $intSection = $this->make(AssessmentInstrumentSection::class, [
            'assessment_instrument_id' => $this->interviewInstrument->id,
            'title' => 'Langkah Wawancara',
            'sequence' => 1,
            'is_required' => true,
            'created_at' => $this->ts(20),
            'updated_at' => $this->ts(20),
        ]);

        $obsItem1 = $this->make(AssessmentInstrumentItem::class, [
            'assessment_instrument_section_id' => $obsSection->id,
            'item_code' => 'OBS-01',
            'question' => 'Jelaskan langkah observasi utama',
            'instruction' => 'Tuliskan jawaban ringkas.',
            'response_type' => AssessmentResponseType::Text,
            'is_required' => true,
            'sequence' => 1,
            'related_competency_unit_id' => $this->competencyUnit->id,
            'related_competency_element_id' => $this->competencyElement->id,
            'related_performance_criteria_id' => $this->performanceCriterion->id,
            'created_at' => $this->ts(20),
            'updated_at' => $this->ts(20),
        ]);
        $obsItem2 = $this->make(AssessmentInstrumentItem::class, [
            'assessment_instrument_section_id' => $obsSection->id,
            'item_code' => 'OBS-02',
            'question' => 'Catatan tambahan observasi',
            'instruction' => null,
            'response_type' => AssessmentResponseType::Text,
            'is_required' => false,
            'sequence' => 2,
            'related_competency_unit_id' => $this->competencyUnit->id,
            'related_competency_element_id' => $this->competencyElement->id,
            'related_performance_criteria_id' => $this->performanceCriterion->id,
            'created_at' => $this->ts(20),
            'updated_at' => $this->ts(20),
        ]);
        $intItem = $this->make(AssessmentInstrumentItem::class, [
            'assessment_instrument_section_id' => $intSection->id,
            'item_code' => 'INT-01',
            'question' => 'Jelaskan pengalaman kerja yang relevan',
            'instruction' => 'Jawab secara lisan.',
            'response_type' => AssessmentResponseType::Text,
            'is_required' => true,
            'sequence' => 1,
            'related_competency_unit_id' => $this->competencyUnit->id,
            'related_competency_element_id' => $this->competencyElement->id,
            'related_performance_criteria_id' => $this->performanceCriterion->id,
            'created_at' => $this->ts(20),
            'updated_at' => $this->ts(20),
        ]);
        $this->instrumentItems = [$obsItem1, $obsItem2, $intItem];

        $snapshotObs = [
            'code' => 'INS-OBS-001',
            'title' => 'Instrumen Observasi Uji',
            'type' => 'observation',
            'type_label' => 'Observasi',
            'description' => 'Instrumen observasi praktik.',
            'instructions' => 'Lakukan observasi sesuai langkah.',
            'method' => 'observasi',
            'version' => '1.0',
            'unit' => ['code' => 'KU-001', 'title' => 'Unit Kompetensi Uji'],
            'element' => ['code' => 'EL-001', 'title' => 'Elemen Uji'],
            'sections' => [[
                'title' => 'Langkah Observasi',
                'items' => [
                    [
                        'id' => $obsItem1->id,
                        'item_code' => 'OBS-01',
                        'question' => 'Jelaskan langkah observasi utama',
                        'response_type' => 'text',
                        'is_required' => true,
                    ],
                    [
                        'id' => $obsItem2->id,
                        'item_code' => 'OBS-02',
                        'question' => 'Catatan tambahan observasi',
                        'response_type' => 'text',
                        'is_required' => false,
                    ],
                ],
            ]],
        ];

        $snapshotInterview = [
            'code' => 'INS-INT-001',
            'title' => 'Instrumen Wawancara Uji',
            'type' => 'interview',
            'type_label' => 'Wawancara',
            'description' => 'Instrumen wawancara.',
            'instructions' => 'Ajukan pertanyaan wawancara.',
            'method' => 'wawancara',
            'version' => '1.0',
            'unit' => ['code' => 'KU-001', 'title' => 'Unit Kompetensi Uji'],
            'element' => ['code' => 'EL-001', 'title' => 'Elemen Uji'],
            'sections' => [[
                'title' => 'Langkah Wawancara',
                'items' => [[
                    'id' => $intItem->id,
                    'item_code' => 'INT-01',
                    'question' => 'Jelaskan pengalaman kerja yang relevan',
                    'response_type' => 'text',
                    'is_required' => true,
                ]],
            ]],
        ];

        $this->observationExecutionInstrument = $this->make(AssessmentExecutionInstrument::class, [
            'assessment_execution_id' => $this->assessment1->id,
            'assessment_instrument_id' => $this->observationInstrument->id,
            'instrument_version' => '1.0',
            'instrument_snapshot' => $snapshotObs,
            'status' => 'filled',
            'filled_by' => $this->asesor1User->id,
            'filled_at' => $this->ts(1, 10),
            'created_at' => $this->ts(1),
            'updated_at' => $this->ts(1),
        ]);

        $this->interviewExecutionInstrument = $this->make(AssessmentExecutionInstrument::class, [
            'assessment_execution_id' => $this->assessment1->id,
            'assessment_instrument_id' => $this->interviewInstrument->id,
            'instrument_version' => '1.0',
            'instrument_snapshot' => $snapshotInterview,
            'status' => 'pending',
            'created_at' => $this->ts(1),
            'updated_at' => $this->ts(1),
        ]);

        $this->otherInterviewExecutionInstrument = $this->make(AssessmentExecutionInstrument::class, [
            'assessment_execution_id' => $this->assessment2->id,
            'assessment_instrument_id' => $this->interviewInstrument->id,
            'instrument_version' => '1.0',
            'instrument_snapshot' => [
                ...$snapshotInterview,
                'code' => 'INS-INT-002',
                'title' => 'Instrumen Wawancara Scope Lain',
                'sections' => [[
                    'title' => 'Langkah Wawancara Lain',
                    'items' => [[
                        'id' => 999001,
                        'item_code' => 'INT-OTHER',
                        'question' => 'Pertanyaan khusus scope lain',
                        'response_type' => 'text',
                        'is_required' => true,
                    ]],
                ]],
            ],
            'status' => 'pending',
            'created_at' => $this->ts(1),
            'updated_at' => $this->ts(1),
        ]);

        $this->make(AssessmentInstrumentResponse::class, [
            'assessment_execution_instrument_id' => $this->observationExecutionInstrument->id,
            'assessment_instrument_item_id' => $obsItem1->id,
            'item_snapshot' => [
                'id' => $obsItem1->id,
                'item_code' => 'OBS-01',
                'question' => 'Jelaskan langkah observasi utama',
                'response_type' => 'text',
                'is_required' => true,
            ],
            'response_value' => ['Jawaban lengkap uji'],
            'notes' => null,
            'filled_by' => $this->asesor1User->id,
            'filled_at' => $this->ts(1, 10),
            'created_at' => $this->ts(1),
            'updated_at' => $this->ts(1),
        ]);

        $this->make(AssessmentResultDetail::class, [
            'assessment_result_id' => $this->result1->id,
            'competency_unit_id' => $this->competencyUnit->id,
            'competency_element_id' => $this->competencyElement->id,
            'performance_criteria_id' => $this->performanceCriterion->id,
            'result' => CompetencyResult::Competent,
            'justification' => 'Justifikasi uji',
            'evidence_summary' => 'Bukti uji',
            'assessor_notes' => 'Catatan asesor uji',
            'assessment_method' => 'observasi',
            'assessed_by' => $this->assessor1->id,
            'assessed_at' => $this->ts(1, 10),
            'created_at' => $this->ts(1),
            'updated_at' => $this->ts(1),
        ]);
    }
}
