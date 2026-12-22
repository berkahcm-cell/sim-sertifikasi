<?php

namespace Tests\Feature\Reports;

use App\Enums\Apl02Status;
use App\Enums\ApplicantProfileStatus;
use App\Enums\AssessorAssignmentRole;
use App\Enums\AssessorAssignmentStatus;
use App\Enums\AssessorRecommendationStatus;
use App\Enums\AssessorStatus;
use App\Enums\AssessmentDocumentationStatus;
use App\Enums\AssessmentResultStatus;
use App\Enums\AssessmentStatus;
use App\Enums\CertificateStatus;
use App\Enums\CertificationDecisionStatus;
use App\Enums\CompetencyResult;
use App\Enums\DocumentStatus;
use App\Enums\EntityStatus;
use App\Enums\FormStatus;
use App\Enums\InvoiceStatus;
use App\Enums\MitraStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ScheduleApplicantStatus;
use App\Enums\ScheduleStatus;
use App\Enums\SchemeStatus;
use App\Enums\TukStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Registration\Models\Apl01Document;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl02Answer;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Models\Registration;
use App\Modules\Reports\Support\ReportCatalog;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Models\SchemeVersion;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorScheme;
use Carbon\CarbonImmutable;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Basis uji integrasi Sprint 22 dengan data PostgreSQL nyata.
 *
 * Fixture sengaja memuat data dalam rentang (today-10 s.d. today) dan data
 * lama (today-400) untuk memverifikasi filter periode, scope, dan agregasi.
 */
abstract class ReportsTestCase extends TestCase
{
    use RefreshDatabase;

    protected CarbonImmutable $today;

    protected string $dateFrom;

    protected string $dateTo;

    /** @var array<string, string> */
    protected array $rangeQuery;

    protected User $superadmin;

    protected User $adminLsp;

    protected User $direktur;

    protected User $adminMitra;

    protected User $adminTuk;

    protected User $asesiUser;

    protected User $asesor1User;

    protected User $asesor2User;

    protected Mitra $mitra1;

    protected Mitra $mitra2;

    protected Tuk $tuk1;

    protected Tuk $tuk2;

    protected Scheme $scheme1;

    protected Scheme $scheme2;

    protected SchemeVersion $schemeVersion1;

    protected SchemeVersion $schemeVersion2;

    protected Applicant $applicant1;

    protected Applicant $applicant2;

    protected Applicant $applicant3;

    protected Applicant $applicant4;

    protected Registration $reg1;

    protected Registration $reg2;

    protected Registration $reg3;

    protected Registration $reg4;

    protected Registration $regOld;

    protected Apl01Form $apl01_1;

    protected Apl01Form $apl01_2;

    protected Apl01Form $apl01_3;

    protected Apl02Form $apl02_1;

    protected Apl02Form $apl02_2;

    protected AssessmentSchedule $schedule1;

    protected AssessmentSchedule $schedule2;

    protected ScheduleAssessor $sa1;

    protected ScheduleAssessor $sa2;

    protected ScheduleApplicant $schedApp1;

    protected ScheduleApplicant $schedApp2;

    protected Assessor $assessor1;

    protected Assessor $assessor2;

    protected Assessment $assessment1;

    protected Assessment $assessment2;

    protected AssessmentResult $result1;

    protected AssessmentResult $result2;

    protected CertificationDecision $decisionSuperseded;

    protected CertificationDecision $decision1;

    protected CertificationDecision $decision2;

    protected CertificationDecision $decisionDraft;

    protected CertificationDecision $decision4;

    protected Certificate $cert1;

    protected Certificate $cert2;

    protected Invoice $invoice1;

    protected Invoice $invoice2;

    protected Invoice $invoiceOld;

    protected Payment $p1;

    protected Payment $p2;

    protected Payment $p3;

    protected Payment $p4;

    protected Payment $paymentOld;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);

        $this->today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $this->dateFrom = $this->today->subDays(10)->toDateString();
        $this->dateTo = $this->today->toDateString();
        $this->rangeQuery = [
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
        ];

        $this->buildFixture();
    }

    protected function ts(int $daysAgo, int $hour = 10, int $minute = 0): CarbonImmutable
    {
        return $this->today->subDays($daysAgo)->setTime($hour, $minute, 0);
    }

    protected function date(int $daysAgo): string
    {
        return $this->today->subDays($daysAgo)->toDateString();
    }

    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $class
     * @param  array<string, mixed>  $attributes
     */
    protected function make(string $class, array $attributes): object
    {
        /** @var \Illuminate\Database\Eloquent\Model $model */
        $model = new $class;
        $model->forceFill($attributes);
        $model->save();

        return $model;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    protected function range(array $query = []): array
    {
        return array_merge($this->rangeQuery, $query);
    }

    protected function reportUrl(string $key, array $query = []): string
    {
        return route(ReportCatalog::routeName($key, 'index'), $query);
    }

    protected function exportUrl(string $key, array $query = []): string
    {
        return route(ReportCatalog::routeName($key, 'export'), $query);
    }

    /**
     * @return array<string, string>
     */
    protected function statsMap(TestResponse $response): array
    {
        $map = [];

        foreach ((array) $response->viewData('stats') as $stat) {
            $map[(string) $stat['label']] = (string) $stat['value'];
        }

        return $map;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function rawRows(TestResponse $response): array
    {
        /** @var \Illuminate\Pagination\LengthAwarePaginator<int, array<string, mixed>> $paginator */
        $paginator = $response->viewData('rows');

        return array_values(array_map(
            static fn (array $row): array => $row['raw'],
            $paginator->items(),
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function displayRows(TestResponse $response): array
    {
        /** @var \Illuminate\Pagination\LengthAwarePaginator<int, array<string, mixed>> $paginator */
        $paginator = $response->viewData('rows');

        return array_values(array_map(
            static fn (array $row): array => $row['display'],
            $paginator->items(),
        ));
    }

    /**
     * @return array<string, float>
     */
    protected function totalsMap(TestResponse $response): array
    {
        return (array) $response->viewData('totals');
    }

    private function buildFixture(): void
    {
        $this->superadmin = User::factory()->withRole(UserRole::Superadmin)->create([
            'name' => 'Superadmin LSP',
            'email' => 'superadmin@example.test',
        ]);
        $this->adminLsp = User::factory()->withRole(UserRole::AdminLsp)->create([
            'name' => 'Admin LSP',
            'email' => 'admin.lsp@example.test',
        ]);
        $this->direktur = User::factory()->withRole(UserRole::Direktur)->create([
            'name' => 'Direktur LSP',
            'email' => 'direktur@example.test',
        ]);
        $this->asesiUser = User::factory()->withRole(UserRole::Asesi)->create([
            'name' => 'Asesi Satu',
            'email' => 'asesi.satu@example.test',
        ]);
        $this->asesor1User = User::factory()->withRole(UserRole::Asesor)->create([
            'name' => 'Asesor Satu',
            'email' => 'asesor.satu@example.test',
        ]);
        $this->asesor2User = User::factory()->withRole(UserRole::Asesor)->create([
            'name' => 'Asesor Dua',
            'email' => 'asesor.dua@example.test',
        ]);

        $this->mitra1 = $this->make(Mitra::class, [
            'code' => 'MTR-001',
            'name' => 'Mitra Alfa',
            'status' => MitraStatus::Active,
            'cooperation_started_at' => $this->date(5),
            'is_active' => true,
            'created_at' => $this->ts(6),
            'updated_at' => $this->ts(6),
        ]);
        $this->mitra2 = $this->make(Mitra::class, [
            'code' => 'MTR-002',
            'name' => 'Mitra Beta',
            'status' => MitraStatus::PendingVerification,
            'cooperation_started_at' => $this->date(4),
            'is_active' => true,
            'created_at' => $this->ts(5),
            'updated_at' => $this->ts(5),
        ]);

        $this->tuk1 = $this->make(Tuk::class, [
            'mitra_id' => $this->mitra1->id,
            'code' => 'TUK-001',
            'name' => 'TUK Alfa',
            'type' => 'mandiri',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'status' => TukStatus::Active,
            'capacity' => 40,
            'valid_from' => $this->date(6),
            'is_active' => true,
            'created_at' => $this->ts(6),
            'updated_at' => $this->ts(6),
        ]);
        $this->tuk2 = $this->make(Tuk::class, [
            'mitra_id' => $this->mitra2->id,
            'code' => 'TUK-002',
            'name' => 'TUK Beta',
            'type' => 'sekolah',
            'city' => 'Bogor',
            'province' => 'Jawa Barat',
            'status' => TukStatus::PendingVerification,
            'capacity' => 30,
            'valid_from' => $this->date(6),
            'is_active' => true,
            'created_at' => $this->ts(6),
            'updated_at' => $this->ts(6),
        ]);

        $this->adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create([
            'name' => 'Admin Mitra Alfa',
            'email' => 'admin.mitra@example.test',
            'mitra_id' => $this->mitra1->id,
        ]);
        $this->adminTuk = User::factory()->withRole(UserRole::AdminTuk)->create([
            'name' => 'Admin TUK Alfa',
            'email' => 'admin.tuk@example.test',
            'tuk_id' => $this->tuk1->id,
        ]);

        $this->scheme1 = $this->make(Scheme::class, [
            'code' => 'SKM-001',
            'name' => 'Skema Alfa',
            'version' => '1.0',
            'status' => SchemeStatus::Active,
            'effective_from' => $this->date(60),
            'is_active' => true,
            'created_at' => $this->ts(60),
            'updated_at' => $this->ts(60),
        ]);
        $this->scheme2 = $this->make(Scheme::class, [
            'code' => 'SKM-002',
            'name' => 'Skema Beta',
            'version' => '2.0',
            'status' => SchemeStatus::Active,
            'effective_from' => $this->date(60),
            'is_active' => true,
            'created_at' => $this->ts(60),
            'updated_at' => $this->ts(60),
        ]);
        $this->schemeVersion1 = $this->make(SchemeVersion::class, [
            'scheme_id' => $this->scheme1->id,
            'version' => '1.0',
            'code' => 'SV-SKM-001-10',
            'name' => 'Skema Alfa versi 1.0',
            'effective_from' => $this->date(60),
            'is_current' => true,
            'created_at' => $this->ts(60),
            'updated_at' => $this->ts(60),
        ]);
        $this->schemeVersion2 = $this->make(SchemeVersion::class, [
            'scheme_id' => $this->scheme2->id,
            'version' => '2.0',
            'code' => 'SV-SKM-002-20',
            'name' => 'Skema Beta versi 2.0',
            'effective_from' => $this->date(60),
            'is_current' => true,
            'created_at' => $this->ts(60),
            'updated_at' => $this->ts(60),
        ]);

        $this->applicant1 = $this->make(Applicant::class, [
            'applicant_number' => 'APP-001',
            'user_id' => $this->asesiUser->id,
            'nik' => '3201010101010001',
            'name' => 'Asesi Satu',
            'email' => 'asesi1@example.test',
            'phone' => '081200000001',
            'education_level' => 'SMA',
            'occupation' => 'Teknisi',
            'status' => EntityStatus::Active,
            'profile_status' => ApplicantProfileStatus::Verified,
            'is_active' => true,
            'created_at' => $this->ts(5),
            'updated_at' => $this->ts(5),
        ]);
        $this->applicant2 = $this->make(Applicant::class, [
            'applicant_number' => 'APP-002',
            'nik' => '3201010101010002',
            'name' => 'Asesi Dua',
            'email' => 'asesi2@example.test',
            'phone' => '081200000002',
            'education_level' => 'D3',
            'occupation' => 'Operator',
            'status' => EntityStatus::Active,
            'profile_status' => ApplicantProfileStatus::Complete,
            'is_active' => true,
            'created_at' => $this->ts(4),
            'updated_at' => $this->ts(4),
        ]);
        $this->applicant4 = $this->make(Applicant::class, [
            'applicant_number' => 'APP-004',
            'nik' => '3201010101010004',
            'name' => 'Asesi Empat',
            'email' => 'asesi4@example.test',
            'phone' => '081200000004',
            'education_level' => 'S1',
            'occupation' => 'Analis',
            'status' => EntityStatus::Active,
            'profile_status' => ApplicantProfileStatus::Verified,
            'is_active' => true,
            'created_at' => $this->ts(3),
            'updated_at' => $this->ts(3),
        ]);
        $this->applicant3 = $this->make(Applicant::class, [
            'applicant_number' => 'APP-003',
            'nik' => '3201010101010003',
            'name' => 'Asesi Lama',
            'email' => 'asesi3@example.test',
            'phone' => '081200000003',
            'education_level' => 'SMA',
            'occupation' => 'Teknisi',
            'status' => EntityStatus::Active,
            'profile_status' => ApplicantProfileStatus::Verified,
            'is_active' => true,
            'created_at' => $this->ts(400),
            'updated_at' => $this->ts(400),
        ]);

        $this->reg1 = $this->make(Registration::class, [
            'registration_number' => 'REG-001',
            'applicant_id' => $this->applicant1->id,
            'mitra_id' => $this->mitra1->id,
            'scheme_id' => $this->scheme1->id,
            'scheme_version_id' => $this->schemeVersion1->id,
            'tuk_id' => $this->tuk1->id,
            'status' => RegistrationStatus::Verified,
            'registered_at' => $this->ts(4),
            'created_at' => $this->ts(4),
            'updated_at' => $this->ts(4),
        ]);
        $this->reg2 = $this->make(Registration::class, [
            'registration_number' => 'REG-002',
            'applicant_id' => $this->applicant2->id,
            'mitra_id' => $this->mitra2->id,
            'scheme_id' => $this->scheme2->id,
            'scheme_version_id' => $this->schemeVersion2->id,
            'tuk_id' => $this->tuk2->id,
            'status' => RegistrationStatus::Verified,
            'registered_at' => $this->ts(3),
            'created_at' => $this->ts(3),
            'updated_at' => $this->ts(3),
        ]);
        $this->reg3 = $this->make(Registration::class, [
            'registration_number' => 'REG-003',
            'applicant_id' => $this->applicant1->id,
            'mitra_id' => $this->mitra1->id,
            'scheme_id' => $this->scheme1->id,
            'scheme_version_id' => $this->schemeVersion1->id,
            'tuk_id' => $this->tuk1->id,
            'status' => RegistrationStatus::Submitted,
            'registered_at' => $this->ts(2),
            'created_at' => $this->ts(2),
            'updated_at' => $this->ts(2),
        ]);
        $this->reg4 = $this->make(Registration::class, [
            'registration_number' => 'REG-004',
            'applicant_id' => $this->applicant4->id,
            'mitra_id' => $this->mitra1->id,
            'scheme_id' => $this->scheme1->id,
            'scheme_version_id' => $this->schemeVersion1->id,
            'tuk_id' => $this->tuk1->id,
            'status' => RegistrationStatus::Verified,
            'registered_at' => $this->ts(2),
            'created_at' => $this->ts(2),
            'updated_at' => $this->ts(2),
        ]);
        $this->regOld = $this->make(Registration::class, [
            'registration_number' => 'REG-OLD',
            'applicant_id' => $this->applicant3->id,
            'mitra_id' => $this->mitra1->id,
            'scheme_id' => $this->scheme1->id,
            'scheme_version_id' => $this->schemeVersion1->id,
            'tuk_id' => $this->tuk1->id,
            'status' => RegistrationStatus::Verified,
            'registered_at' => $this->ts(400),
            'created_at' => $this->ts(400),
            'updated_at' => $this->ts(400),
        ]);

        $this->apl01_1 = $this->make(Apl01Form::class, [
            'registration_id' => $this->reg1->id,
            'applicant_id' => $this->applicant1->id,
            'form_number' => 'APL01-001',
            'purpose' => 'initial',
            'status' => FormStatus::Verified,
            'submitted_at' => $this->ts(4, 11),
            'reviewed_at' => $this->ts(3, 11),
            'created_at' => $this->ts(4),
            'updated_at' => $this->ts(3),
        ]);
        $this->apl01_2 = $this->make(Apl01Form::class, [
            'registration_id' => $this->reg2->id,
            'applicant_id' => $this->applicant2->id,
            'form_number' => 'APL01-002',
            'purpose' => 'initial',
            'status' => FormStatus::Submitted,
            'submitted_at' => $this->ts(3, 11),
            'created_at' => $this->ts(3),
            'updated_at' => $this->ts(3),
        ]);
        $this->apl01_3 = $this->make(Apl01Form::class, [
            'registration_id' => $this->reg3->id,
            'applicant_id' => $this->applicant1->id,
            'form_number' => 'APL01-003',
            'purpose' => 'renewal',
            'status' => FormStatus::Draft,
            'submitted_at' => null,
            'created_at' => $this->ts(2),
            'updated_at' => $this->ts(2),
        ]);

        $this->make(Apl01Document::class, [
            'registration_id' => $this->reg1->id,
            'apl01_form_id' => $this->apl01_1->id,
            'document_type' => 'ktp',
            'title' => 'KTP',
            'file_path' => 'private/apl01/ktp.pdf',
            'original_name' => 'ktp.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'version' => 1,
            'is_current' => true,
            'status' => DocumentStatus::Valid,
            'created_at' => $this->ts(4),
            'updated_at' => $this->ts(4),
        ]);
        $this->make(Apl01Document::class, [
            'registration_id' => $this->reg1->id,
            'apl01_form_id' => $this->apl01_1->id,
            'document_type' => 'ijazah',
            'title' => 'Ijazah lama',
            'file_path' => 'private/apl01/ijazah-lama.pdf',
            'original_name' => 'ijazah-lama.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 2048,
            'version' => 1,
            'is_current' => false,
            'status' => DocumentStatus::Valid,
            'created_at' => $this->ts(5),
            'updated_at' => $this->ts(5),
        ]);

        $this->apl02_1 = $this->make(Apl02Form::class, [
            'registration_id' => $this->reg1->id,
            'applicant_id' => $this->applicant1->id,
            'apl01_form_id' => $this->apl01_1->id,
            'form_number' => 'APL02-001',
            'scheme_id' => $this->scheme1->id,
            'scheme_version_id' => $this->schemeVersion1->id,
            'status' => Apl02Status::Accepted,
            'submitted_at' => $this->ts(3, 11),
            'created_at' => $this->ts(4),
            'updated_at' => $this->ts(3),
        ]);
        $this->apl02_2 = $this->make(Apl02Form::class, [
            'registration_id' => $this->reg2->id,
            'applicant_id' => $this->applicant2->id,
            'form_number' => 'APL02-002',
            'scheme_id' => $this->scheme2->id,
            'scheme_version_id' => $this->schemeVersion2->id,
            'status' => Apl02Status::Accepted,
            'submitted_at' => $this->ts(3, 11),
            'created_at' => $this->ts(4),
            'updated_at' => $this->ts(3),
        ]);
        foreach (['K', 'K', 'BK', null] as $index => $assessment) {
            $this->make(Apl02Answer::class, [
                'apl02_form_id' => $this->apl02_1->id,
                'self_assessment' => $assessment,
                'created_at' => $this->ts(4),
                'updated_at' => $this->ts(4),
            ]);
        }
        foreach (['K', 'BK'] as $assessment) {
            $this->make(Apl02Answer::class, [
                'apl02_form_id' => $this->apl02_2->id,
                'self_assessment' => $assessment,
                'created_at' => $this->ts(4),
                'updated_at' => $this->ts(4),
            ]);
        }

        $this->schedule1 = $this->make(AssessmentSchedule::class, [
            'schedule_number' => 'JAD-001',
            'scheme_id' => $this->scheme1->id,
            'scheme_version_id' => $this->schemeVersion1->id,
            'mitra_id' => $this->mitra1->id,
            'tuk_id' => $this->tuk1->id,
            'title' => 'Jadwal Alfa',
            'assessment_date' => $this->date(1),
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'participant_capacity' => 20,
            'participant_count' => 1,
            'scheme_name_snapshot' => 'Skema Alfa',
            'scheme_version_snapshot' => '1.0',
            'tuk_name_snapshot' => 'TUK Alfa',
            'status' => ScheduleStatus::Confirmed,
            'created_at' => $this->ts(4),
            'updated_at' => $this->ts(3),
        ]);
        $this->schedule2 = $this->make(AssessmentSchedule::class, [
            'schedule_number' => 'JAD-002',
            'scheme_id' => $this->scheme2->id,
            'scheme_version_id' => $this->schemeVersion2->id,
            'mitra_id' => $this->mitra2->id,
            'tuk_id' => $this->tuk2->id,
            'title' => 'Jadwal Beta',
            'assessment_date' => $this->date(1),
            'start_time' => '09:00:00',
            'end_time' => '13:00:00',
            'participant_capacity' => 15,
            'participant_count' => 1,
            'scheme_name_snapshot' => 'Skema Beta',
            'scheme_version_snapshot' => '2.0',
            'tuk_name_snapshot' => 'TUK Beta',
            'status' => ScheduleStatus::Scheduled,
            'created_at' => $this->ts(4),
            'updated_at' => $this->ts(3),
        ]);

        $this->assessor1 = $this->make(Assessor::class, [
            'user_id' => $this->asesor1User->id,
            'mitra_id' => $this->mitra1->id,
            'tuk_id' => $this->tuk1->id,
            'registration_number' => 'ASR-001',
            'name' => 'Asesor Satu',
            'email' => 'asesor1@example.test',
            'national_id' => '3201010101010011',
            'status' => AssessorStatus::Active,
            'is_active' => true,
            'created_at' => $this->ts(30),
            'updated_at' => $this->ts(30),
        ]);
        $this->assessor2 = $this->make(Assessor::class, [
            'user_id' => $this->asesor2User->id,
            'mitra_id' => $this->mitra2->id,
            'tuk_id' => $this->tuk2->id,
            'registration_number' => 'ASR-002',
            'name' => 'Asesor Dua',
            'email' => 'asesor2@example.test',
            'national_id' => '3201010101010012',
            'status' => AssessorStatus::Active,
            'is_active' => true,
            'created_at' => $this->ts(30),
            'updated_at' => $this->ts(30),
        ]);
        $this->make(AssessorScheme::class, [
            'assessor_id' => $this->assessor1->id,
            'scheme_id' => $this->scheme1->id,
            'assigned_at' => $this->date(30),
            'expires_at' => $this->date(-365),
            'is_active' => true,
            'created_at' => $this->ts(30),
            'updated_at' => $this->ts(30),
        ]);
        $this->make(AssessorScheme::class, [
            'assessor_id' => $this->assessor2->id,
            'scheme_id' => $this->scheme2->id,
            'assigned_at' => $this->date(30),
            'expires_at' => $this->date(-365),
            'is_active' => true,
            'created_at' => $this->ts(30),
            'updated_at' => $this->ts(30),
        ]);

        $this->sa1 = $this->make(ScheduleAssessor::class, [
            'assignment_number' => 'SASG-001',
            'assessment_schedule_id' => $this->schedule1->id,
            'assessor_id' => $this->assessor1->id,
            'role' => AssessorAssignmentRole::LeadAssessor,
            'status' => AssessorAssignmentStatus::Confirmed,
            'assigned_at' => $this->ts(2, 9),
            'created_at' => $this->ts(2),
            'updated_at' => $this->ts(2),
        ]);
        $this->sa2 = $this->make(ScheduleAssessor::class, [
            'assignment_number' => 'SASG-002',
            'assessment_schedule_id' => $this->schedule2->id,
            'assessor_id' => $this->assessor2->id,
            'role' => AssessorAssignmentRole::LeadAssessor,
            'status' => AssessorAssignmentStatus::Cancelled,
            'assigned_at' => $this->ts(2, 9),
            'cancelled_at' => $this->ts(1),
            'cancellation_reason' => 'Penugasan dibatalkan',
            'created_at' => $this->ts(2),
            'updated_at' => $this->ts(1),
        ]);

        $this->schedApp1 = $this->make(ScheduleApplicant::class, [
            'assessment_schedule_id' => $this->schedule1->id,
            'registration_id' => $this->reg1->id,
            'applicant_id' => $this->applicant1->id,
            'status' => ScheduleApplicantStatus::Confirmed,
            'registered_at' => $this->ts(3),
            'created_at' => $this->ts(3),
            'updated_at' => $this->ts(3),
        ]);
        $this->schedApp2 = $this->make(ScheduleApplicant::class, [
            'assessment_schedule_id' => $this->schedule2->id,
            'registration_id' => $this->reg2->id,
            'applicant_id' => $this->applicant2->id,
            'status' => ScheduleApplicantStatus::Registered,
            'registered_at' => $this->ts(3),
            'created_at' => $this->ts(3),
            'updated_at' => $this->ts(3),
        ]);

        $this->assessment1 = $this->make(Assessment::class, [
            'execution_number' => 'ASE-001',
            'registration_id' => $this->reg1->id,
            'assessment_schedule_id' => $this->schedule1->id,
            'applicant_id' => $this->applicant1->id,
            'scheme_id' => $this->scheme1->id,
            'scheme_version_id' => $this->schemeVersion1->id,
            'assessor_id' => $this->assessor1->id,
            'lead_assessor_id' => $this->assessor1->id,
            'status' => AssessmentStatus::Completed,
            'documentation_status' => AssessmentDocumentationStatus::Accepted,
            'started_at' => $this->ts(2, 9),
            'submitted_at' => $this->ts(1, 9),
            'reviewed_at' => $this->ts(1, 10),
            'closed_at' => $this->ts(1, 11),
            'created_at' => $this->ts(2),
            'updated_at' => $this->ts(1),
        ]);
        $this->assessment2 = $this->make(Assessment::class, [
            'execution_number' => 'ASE-002',
            'registration_id' => $this->reg2->id,
            'assessment_schedule_id' => $this->schedule2->id,
            'applicant_id' => $this->applicant2->id,
            'scheme_id' => $this->scheme2->id,
            'scheme_version_id' => $this->schemeVersion2->id,
            'assessor_id' => $this->assessor2->id,
            'lead_assessor_id' => $this->assessor2->id,
            'status' => AssessmentStatus::InProgress,
            'documentation_status' => AssessmentDocumentationStatus::Draft,
            'started_at' => $this->ts(2, 9),
            'created_at' => $this->ts(2),
            'updated_at' => $this->ts(2),
        ]);

        $this->result1 = $this->make(AssessmentResult::class, [
            'assessment_id' => $this->assessment1->id,
            'assessment_execution_id' => $this->assessment1->id,
            'result_number' => 'RES-001',
            'registration_id' => $this->reg1->id,
            'scheme_id' => $this->scheme1->id,
            'scheme_version_id' => $this->schemeVersion1->id,
            'lead_assessor_id' => $this->assessor1->id,
            'result_status' => AssessmentResultStatus::Reviewed,
            'assessor_recommendation' => AssessorRecommendationStatus::Competent,
            'result' => CompetencyResult::Competent,
            'submitted_at' => $this->ts(1, 9),
            'reviewed_at' => $this->ts(1, 10),
            'version_number' => 1,
            'created_at' => $this->ts(1),
            'updated_at' => $this->ts(1),
        ]);
        $this->result2 = $this->make(AssessmentResult::class, [
            'assessment_id' => $this->assessment2->id,
            'assessment_execution_id' => $this->assessment2->id,
            'result_number' => 'RES-002',
            'registration_id' => $this->reg2->id,
            'scheme_id' => $this->scheme2->id,
            'scheme_version_id' => $this->schemeVersion2->id,
            'lead_assessor_id' => $this->assessor2->id,
            'result_status' => AssessmentResultStatus::Submitted,
            'assessor_recommendation' => AssessorRecommendationStatus::NotYetCompetent,
            'result' => CompetencyResult::NotYetCompetent,
            'submitted_at' => $this->ts(1, 9),
            'version_number' => 1,
            'created_at' => $this->ts(1),
            'updated_at' => $this->ts(1),
        ]);

        $this->decisionSuperseded = $this->make(CertificationDecision::class, [
            'registration_id' => $this->reg1->id,
            'assessment_id' => $this->assessment1->id,
            'assessment_result_id' => $this->result1->id,
            'assessment_execution_id' => $this->assessment1->id,
            'applicant_id' => $this->applicant1->id,
            'scheme_id' => $this->scheme1->id,
            'scheme_version_id' => $this->schemeVersion1->id,
            'mitra_id' => $this->mitra1->id,
            'tuk_id' => $this->tuk1->id,
            'assessor_recommendation' => AssessorRecommendationStatus::NotYetCompetent,
            'decision_number' => 'KEP-000',
            'decision_status' => CertificationDecisionStatus::NotYetCompetent,
            'decision_reason' => 'Versi awal yang telah digantikan.',
            'decided_by' => $this->adminLsp->id,
            'decided_by_name' => 'Admin LSP',
            'decided_at' => $this->ts(1, 10),
            'version_number' => 1,
            'is_current' => false,
            'created_at' => $this->ts(1, 10),
            'updated_at' => $this->ts(1, 10),
        ]);
        $this->decision1 = $this->make(CertificationDecision::class, [
            'registration_id' => $this->reg1->id,
            'assessment_id' => $this->assessment1->id,
            'assessment_result_id' => $this->result1->id,
            'assessment_execution_id' => $this->assessment1->id,
            'applicant_id' => $this->applicant1->id,
            'scheme_id' => $this->scheme1->id,
            'scheme_version_id' => $this->schemeVersion1->id,
            'mitra_id' => $this->mitra1->id,
            'tuk_id' => $this->tuk1->id,
            'assessor_recommendation' => AssessorRecommendationStatus::Competent,
            'decision_number' => 'KEP-001',
            'decision_status' => CertificationDecisionStatus::Competent,
            'decision_reason' => 'Memenuhi seluruh kriteria.',
            'decided_by' => $this->adminLsp->id,
            'decided_by_name' => 'Admin LSP',
            'decided_at' => $this->ts(1, 11),
            'effective_date' => $this->date(1),
            'expiry_date' => $this->today->addYears(3)->toDateString(),
            'version_number' => 2,
            'is_current' => true,
            'supersedes_decision_id' => $this->decisionSuperseded->id,
            'created_at' => $this->ts(1, 11),
            'updated_at' => $this->ts(1, 11),
        ]);
        $this->decisionSuperseded->forceFill([
            'superseded_by_decision_id' => $this->decision1->id,
        ])->save();

        $this->decision2 = $this->make(CertificationDecision::class, [
            'registration_id' => $this->reg2->id,
            'assessment_id' => $this->assessment2->id,
            'assessment_result_id' => $this->result2->id,
            'assessment_execution_id' => $this->assessment2->id,
            'applicant_id' => $this->applicant2->id,
            'scheme_id' => $this->scheme2->id,
            'scheme_version_id' => $this->schemeVersion2->id,
            'mitra_id' => $this->mitra2->id,
            'tuk_id' => $this->tuk2->id,
            'assessor_recommendation' => AssessorRecommendationStatus::NotYetCompetent,
            'decision_number' => 'KEP-002',
            'decision_status' => CertificationDecisionStatus::NotYetCompetent,
            'decision_reason' => 'Belum memenuhi seluruh kriteria.',
            'decided_by' => $this->adminLsp->id,
            'decided_by_name' => 'Admin LSP',
            'decided_at' => $this->ts(1, 12),
            'version_number' => 1,
            'is_current' => true,
            'created_at' => $this->ts(1, 12),
            'updated_at' => $this->ts(1, 12),
        ]);
        $this->decisionDraft = $this->make(CertificationDecision::class, [
            'registration_id' => $this->reg3->id,
            'applicant_id' => $this->applicant1->id,
            'scheme_id' => $this->scheme1->id,
            'scheme_version_id' => $this->schemeVersion1->id,
            'mitra_id' => $this->mitra1->id,
            'tuk_id' => $this->tuk1->id,
            'decision_status' => CertificationDecisionStatus::Draft,
            'decided_at' => null,
            'version_number' => 1,
            'is_current' => true,
            'created_at' => $this->ts(2, 10),
            'updated_at' => $this->ts(2, 10),
        ]);
        $this->decision4 = $this->make(CertificationDecision::class, [
            'registration_id' => $this->reg4->id,
            'applicant_id' => $this->applicant4->id,
            'scheme_id' => $this->scheme1->id,
            'scheme_version_id' => $this->schemeVersion1->id,
            'mitra_id' => $this->mitra1->id,
            'tuk_id' => $this->tuk1->id,
            'assessor_recommendation' => AssessorRecommendationStatus::Competent,
            'decision_number' => 'KEP-004',
            'decision_status' => CertificationDecisionStatus::Competent,
            'decision_reason' => 'Memenuhi seluruh kriteria.',
            'decided_by' => $this->adminLsp->id,
            'decided_by_name' => 'Admin LSP',
            'decided_at' => $this->ts(2, 11),
            'effective_date' => $this->date(2),
            'expiry_date' => $this->today->addYears(3)->toDateString(),
            'version_number' => 1,
            'is_current' => true,
            'created_at' => $this->ts(2, 11),
            'updated_at' => $this->ts(2, 11),
        ]);

        $this->cert1 = $this->make(Certificate::class, [
            'certificate_number' => 'CERT-001',
            'certification_decision_id' => $this->decision1->id,
            'registration_id' => $this->reg1->id,
            'applicant_id' => $this->applicant1->id,
            'scheme_id' => $this->scheme1->id,
            'status' => CertificateStatus::Active,
            'issued_at' => $this->ts(1, 13),
            'valid_from' => $this->date(1),
            'valid_until' => $this->today->addYears(3)->toDateString(),
            'verification_code' => 'VER-001',
            'verification_token' => 'token-001',
            'verification_url' => 'http://localhost/verify/token-001',
            'created_at' => $this->ts(1, 13),
            'updated_at' => $this->ts(1, 13),
        ]);
        $this->cert2 = $this->make(Certificate::class, [
            'certificate_number' => 'CERT-002',
            'certification_decision_id' => $this->decision4->id,
            'registration_id' => $this->reg4->id,
            'applicant_id' => $this->applicant4->id,
            'scheme_id' => $this->scheme1->id,
            'status' => CertificateStatus::Expired,
            'issued_at' => $this->ts(2, 13),
            'valid_from' => $this->date(2),
            'valid_until' => $this->date(1),
            'verification_code' => 'VER-002',
            'verification_token' => 'token-002',
            'verification_url' => 'http://localhost/verify/token-002',
            'created_at' => $this->ts(2, 13),
            'updated_at' => $this->ts(2, 13),
        ]);

        $this->invoice1 = $this->make(Invoice::class, [
            'invoice_number' => 'INV-001',
            'registration_id' => $this->reg1->id,
            'applicant_id' => $this->applicant1->id,
            'scheme_id' => $this->scheme1->id,
            'mitra_id' => $this->mitra1->id,
            'tuk_id' => $this->tuk1->id,
            'subtotal' => 1000000,
            'total_amount' => 1000000,
            'invoice_date' => $this->date(2),
            'due_date' => $this->date(-5),
            'invoice_status' => InvoiceStatus::Issued,
            'issued_at' => $this->ts(2),
            'created_at' => $this->ts(2),
            'updated_at' => $this->ts(2),
        ]);
        $this->invoice2 = $this->make(Invoice::class, [
            'invoice_number' => 'INV-002',
            'registration_id' => $this->reg2->id,
            'applicant_id' => $this->applicant2->id,
            'scheme_id' => $this->scheme2->id,
            'mitra_id' => $this->mitra2->id,
            'tuk_id' => $this->tuk2->id,
            'subtotal' => 750000,
            'total_amount' => 750000,
            'invoice_date' => $this->date(2),
            'due_date' => $this->date(-2),
            'invoice_status' => InvoiceStatus::Cancelled,
            'issued_at' => $this->ts(2),
            'cancelled_at' => $this->ts(1),
            'cancel_reason' => 'Pendaftaran dibatalkan',
            'created_at' => $this->ts(2),
            'updated_at' => $this->ts(1),
        ]);
        $this->invoiceOld = $this->make(Invoice::class, [
            'invoice_number' => 'INV-OLD',
            'registration_id' => $this->regOld->id,
            'applicant_id' => $this->applicant3->id,
            'scheme_id' => $this->scheme1->id,
            'mitra_id' => $this->mitra1->id,
            'tuk_id' => $this->tuk1->id,
            'subtotal' => 5000000,
            'total_amount' => 5000000,
            'invoice_date' => $this->date(400),
            'due_date' => $this->date(390),
            'invoice_status' => InvoiceStatus::Issued,
            'issued_at' => $this->ts(400),
            'created_at' => $this->ts(400),
            'updated_at' => $this->ts(400),
        ]);

        $this->p1 = $this->make(Payment::class, [
            'payment_number' => 'PAY-001',
            'registration_id' => $this->reg1->id,
            'invoice_id' => $this->invoice1->id,
            'applicant_id' => $this->applicant1->id,
            'invoice_number' => 'INV-001',
            'amount' => 400000,
            'currency' => 'IDR',
            'method' => 'bank_transfer',
            'payment_method' => PaymentMethod::BankTransfer,
            'payment_channel' => 'bank_transfer',
            'payment_date' => $this->date(2),
            'status' => PaymentStatus::Paid,
            'payment_status' => PaymentRecordStatus::Verified,
            'paid_at' => $this->ts(2, 11),
            'verified_by' => $this->adminLsp->id,
            'verified_at' => $this->ts(2, 11),
            'created_at' => $this->ts(2),
            'updated_at' => $this->ts(2),
        ]);
        $this->p2 = $this->make(Payment::class, [
            'payment_number' => 'PAY-002',
            'registration_id' => $this->reg1->id,
            'invoice_id' => $this->invoice1->id,
            'applicant_id' => $this->applicant1->id,
            'invoice_number' => 'INV-001',
            'amount' => 200000,
            'currency' => 'IDR',
            'method' => 'bank_transfer',
            'payment_method' => PaymentMethod::BankTransfer,
            'payment_date' => $this->date(1),
            'status' => PaymentStatus::Pending,
            'payment_status' => PaymentRecordStatus::Pending,
            'created_at' => $this->ts(1),
            'updated_at' => $this->ts(1),
        ]);
        $this->p3 = $this->make(Payment::class, [
            'payment_number' => 'PAY-003',
            'registration_id' => $this->reg1->id,
            'invoice_id' => $this->invoice1->id,
            'applicant_id' => $this->applicant1->id,
            'invoice_number' => 'INV-001',
            'amount' => 100000,
            'currency' => 'IDR',
            'method' => 'bank_transfer',
            'payment_method' => PaymentMethod::BankTransfer,
            'payment_date' => $this->date(1),
            'status' => PaymentStatus::Failed,
            'payment_status' => PaymentRecordStatus::Rejected,
            'rejection_reason' => 'Bukti tidak valid',
            'created_at' => $this->ts(1),
            'updated_at' => $this->ts(1),
        ]);
        $this->p4 = $this->make(Payment::class, [
            'payment_number' => 'PAY-004',
            'registration_id' => $this->reg2->id,
            'invoice_id' => $this->invoice2->id,
            'applicant_id' => $this->applicant2->id,
            'invoice_number' => 'INV-002',
            'amount' => 300000,
            'currency' => 'IDR',
            'method' => 'bank_transfer',
            'payment_method' => PaymentMethod::BankTransfer,
            'payment_date' => $this->date(1),
            'status' => PaymentStatus::Pending,
            'payment_status' => PaymentRecordStatus::Pending,
            'created_at' => $this->ts(1),
            'updated_at' => $this->ts(1),
        ]);
        $this->paymentOld = $this->make(Payment::class, [
            'payment_number' => 'PAY-OLD',
            'registration_id' => $this->regOld->id,
            'invoice_id' => $this->invoiceOld->id,
            'applicant_id' => $this->applicant3->id,
            'invoice_number' => 'INV-OLD',
            'amount' => 50000,
            'currency' => 'IDR',
            'method' => 'bank_transfer',
            'payment_method' => PaymentMethod::BankTransfer,
            'payment_date' => $this->date(400),
            'status' => PaymentStatus::Paid,
            'payment_status' => PaymentRecordStatus::Verified,
            'verified_by' => $this->adminLsp->id,
            'verified_at' => $this->ts(400),
            'created_at' => $this->ts(400),
            'updated_at' => $this->ts(400),
        ]);
    }
}
