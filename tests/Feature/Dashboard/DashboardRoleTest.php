<?php

namespace Tests\Feature\Dashboard;

use App\Enums\Apl02Status;
use App\Enums\AssessmentStatus;
use App\Enums\CertificateStatus;
use App\Enums\CompetencyResult;
use App\Enums\DocumentStatus;
use App\Enums\FormStatus;
use App\Enums\RecommendationStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ScheduleApplicantStatus;
use App\Enums\ScheduleStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Assessment\Models\AssessorRecommendation;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Apl01Document;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Services\Dashboard\AdminLspDashboardService;
use App\Services\Dashboard\AdminMitraDashboardService;
use App\Services\Dashboard\DateRange;
use App\Services\Dashboard\SuperadminDashboardService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DashboardRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_superadmin_dashboard_renders_with_data(): void
    {
        $scenario = $this->scenario();
        $user = User::factory()->withRole(UserRole::Superadmin)->create();

        $response = $this->actingAs($user)->get(route('dashboard.superadmin'));

        $response
            ->assertOk()
            ->assertSee('Dashboard Superadmin')
            ->assertSee('Total Pengguna')
            ->assertSee('Distribusi Pengguna per Role')
            ->assertSee('Pengguna Terbaru');
    }

    public function test_admin_lsp_dashboard_renders_with_data(): void
    {
        $scenario = $this->scenario();
        $user = User::factory()->withRole(UserRole::AdminLsp)->create();

        $response = $this->actingAs($user)->get(route('dashboard.admin-lsp'));

        $response
            ->assertOk()
            ->assertSee('Dashboard Admin LSP')
            ->assertSee('Pendaftaran Baru')
            ->assertSee('Pendaftaran Terbaru')
            ->assertSee($scenario['registrationA']->registration_number);
    }

    public function test_direktur_dashboard_renders_with_data(): void
    {
        $this->scenario();
        $user = User::factory()->withRole(UserRole::Direktur)->create();

        $response = $this->actingAs($user)->get(route('dashboard.direktur'));

        $response
            ->assertOk()
            ->assertSee('Dashboard Direktur')
            ->assertSee('Persentase Kompeten')
            ->assertSee('Ringkasan Kinerja Mitra');
    }

    public function test_admin_mitra_dashboard_is_scoped_to_own_mitra(): void
    {
        $scenario = $this->scenario();
        $user = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $scenario['mitraA']->id]);

        $response = $this->actingAs($user)->get(route('dashboard.admin-mitra'));

        $response
            ->assertOk()
            ->assertSee('Dashboard Admin Mitra')
            ->assertSee($scenario['mitraA']->name)
            ->assertSee($scenario['registrationA']->registration_number)
            ->assertDontSee($scenario['registrationB']->registration_number)
            ->assertDontSee($scenario['applicantB']->name);
    }

    public function test_admin_tuk_dashboard_is_scoped_to_own_tuk(): void
    {
        $scenario = $this->scenario();
        $user = User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $scenario['tukA']->id]);

        $response = $this->actingAs($user)->get(route('dashboard.admin-tuk'));

        $response
            ->assertOk()
            ->assertSee('Dashboard Admin TUK')
            ->assertSee($scenario['tukA']->name)
            ->assertSee($scenario['applicantA']->name)
            ->assertDontSee($scenario['applicantB']->name);
    }

    public function test_asesor_dashboard_is_scoped_to_own_assignments(): void
    {
        $scenario = $this->scenario();
        $user = $scenario['assessorUser'];

        $response = $this->actingAs($user)->get(route('dashboard.asesor'));

        $response
            ->assertOk()
            ->assertSee('Dashboard Asesor')
            ->assertSee($scenario['applicantA']->name)
            ->assertDontSee($scenario['applicantB']->name);
    }

    public function test_asesi_dashboard_shows_personal_progress(): void
    {
        $scenario = $this->scenario();
        $user = $scenario['asesiUser'];

        $response = $this->actingAs($user)->get(route('dashboard.asesi'));

        $response
            ->assertOk()
            ->assertSee('Dashboard Asesi')
            ->assertSee('Progres Sertifikasi')
            ->assertSee('Riwayat Pendaftaran')
            ->assertSee($scenario['scheme']->name);
    }

    public function test_role_cannot_open_another_role_dashboard(): void
    {
        $scenario = $this->scenario();
        $user = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $scenario['mitraA']->id]);

        $this->actingAs($user)->get(route('dashboard.superadmin'))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard.admin-lsp'))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard.direktur'))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard.admin-tuk'))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard.asesor'))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard.asesi'))->assertForbidden();
    }

    public function test_quick_navigation_links_point_to_available_modules_for_every_role(): void
    {
        $expectedByRole = [
            UserRole::Superadmin->value => [
                route('users.index'),
                route('roles.index'),
                route('mitras.index'),
                route('tuks.index'),
                route('schemes.index'),
                route('admin.backup.dashboard'),
                route('admin.application-settings.dashboard'),
            ],
            UserRole::AdminLsp->value => [
                route('applicants.index'),
                route('registrations.index'),
                route('assessment-schedules.index'),
                route('assessor-assignments.index'),
                route('certification-decisions.index'),
                route('certificates.index'),
                route('admin.reports.dashboard'),
            ],
            UserRole::Direktur->value => [
                route('admin.reports.dashboard'),
                route('mitras.index'),
                route('tuks.index'),
                route('assessors.index'),
                route('certification-decisions.index'),
                route('certificates.index'),
            ],
            UserRole::AdminMitra->value => [
                route('applicants.index'),
                route('applicants.create'),
                route('registrations.index'),
                route('assessment-schedules.index'),
                route('admin.reports.mitras.index'),
            ],
            UserRole::AdminTuk->value => [],
            UserRole::Asesor->value => [
                route('assessment-schedules.index'),
                route('applicants.index'),
                route('assessment-instruments.index'),
                route('assessment-executions.my.index'),
                route('assessment-results.my.index'),
            ],
            UserRole::Asesi->value => [
                route('applicant.profile.edit'),
                route('registrations.my.create'),
                route('registrations.my.index'),
                route('apl02.my.index'),
                route('assessment-schedules.my.index'),
            ],
        ];

        foreach (UserRole::cases() as $role) {
            $user = $this->makeUserForRole($role);
            $response = $this->actingAs($user)->get(route('dashboard.'.$this->routeSuffix($role)));

            $response->assertOk()->assertSee('Navigasi Cepat')->assertDontSee('Modul berikutnya');

            if ($role === UserRole::AdminTuk) {
                $tukId = $user->tuk_id;

                $this->actingAs($user)
                    ->get(route('dashboard.admin-tuk'))
                    ->assertOk()
                    ->assertSee(route('tuks.facilities.index', ['tuk' => $tukId]))
                    ->assertSee(route('tuks.documents.index', ['tuk' => $tukId]));

                continue;
            }

            foreach ($expectedByRole[$role->value] as $url) {
                $response->assertSee($url);
            }
        }
    }

    public function test_dashboards_render_empty_states_without_source_data(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = $this->makeUserForRole($role);

            $response = $this->actingAs($user)->get(route('dashboard.'.$this->routeSuffix($role)));

            $response->assertOk();
        }

        $user = User::factory()->withRole(UserRole::AdminLsp)->create();
        $this->actingAs($user)
            ->get(route('dashboard.admin-lsp'))
            ->assertOk()
            ->assertSee('Data belum tersedia');
    }

    public function test_date_filter_changes_admin_lsp_statistics(): void
    {
        $recent = Registration::factory()->create(['registered_at' => now()]);
        $older = Registration::factory()->create(['registered_at' => now()->subDays(40)]);
        $user = User::factory()->withRole(UserRole::AdminLsp)->create();
        $service = app(AdminLspDashboardService::class);

        $today = $service->data($user, $this->range(['filter' => 'today']));
        $this->assertSame(1, $this->kpiValue($today, 'Pendaftaran Baru'));

        $last30 = $service->data($user, $this->range(['filter' => '30_days']));
        $this->assertSame(1, $this->kpiValue($last30, 'Pendaftaran Baru'));

        $thisYear = $service->data($user, $this->range(['filter' => 'this_year']));
        $this->assertSame(2, $this->kpiValue($thisYear, 'Pendaftaran Baru'));

        $custom = $service->data($user, $this->range([
            'filter' => 'custom',
            'start_date' => $older->registered_at->toDateString(),
            'end_date' => $older->registered_at->toDateString(),
        ]));
        $this->assertSame(1, $this->kpiValue($custom, 'Pendaftaran Baru'));
    }

    public function test_custom_date_range_is_validated(): void
    {
        $this->expectException(ValidationException::class);

        DateRange::fromRequest(Request::create('/dashboard/admin-lsp', 'GET', [
            'filter' => 'custom',
            'start_date' => '2026-05-10',
            'end_date' => '2026-05-01',
        ]));
    }

    public function test_chart_aggregation_matches_registration_count(): void
    {
        $registrationA = Registration::factory()->create(['registered_at' => now()]);
        Registration::factory()->create(['registered_at' => now()->subDays(40)]);
        $user = User::factory()->withRole(UserRole::AdminLsp)->create();

        $data = app(AdminLspDashboardService::class)->data($user, $this->range(['filter' => 'this_year']));
        $chart = $this->chart($data, 'Pendaftaran per Bulan');

        $this->assertSame(2, array_sum($chart['datasets'][0]['data']));
        $this->assertNotEmpty($chart['labels']);
        $this->assertFalse($chart['empty']);
        $this->assertNotNull($registrationA);
    }

    public function test_superadmin_role_distribution_uses_actual_role_counts(): void
    {
        $scenario = $this->scenario();

        $data = app(SuperadminDashboardService::class)->data(
            $scenario['superadmin'],
            $this->range(['filter' => 'this_year']),
        );

        $chart = $this->chart($data, 'Distribusi Pengguna per Role');
        $index = array_search('Admin Mitra', $chart['labels'], true);

        $this->assertNotFalse($index);
        $this->assertSame(1, $chart['datasets'][0]['data'][$index]);
    }

    public function test_mitra_dashboard_kpis_exclude_other_mitra(): void
    {
        $scenario = $this->scenario();

        $data = app(AdminMitraDashboardService::class)->data(
            $scenario['adminMitra'],
            $this->range(['filter' => 'this_year']),
        );

        $this->assertSame(1, $this->kpiValue($data, 'Pendaftaran Baru'));
        $this->assertSame(1, $this->kpiValue($data, 'Sertifikat Diterbitkan'));
    }

    /**
     * Build a complete, cross-tenant scenario.
     *
     * @return array<string, mixed>
     */
    private function scenario(): array
    {
        $scheme = Scheme::factory()->create(['name' => 'Skema Uji Kompetensi']);

        $mitraA = Mitra::factory()->create(['name' => 'Mitra Alfa']);
        $mitraB = Mitra::factory()->create(['name' => 'Mitra Beta']);

        $tukA = Tuk::factory()->create(['mitra_id' => $mitraA->id, 'name' => 'TUK Alfa']);
        $tukB = Tuk::factory()->create(['mitra_id' => $mitraB->id, 'name' => 'TUK Beta']);

        $asesiUser = User::factory()->withRole(UserRole::Asesi)->create(['name' => 'Pengguna Asesi']);
        $applicantA = Applicant::factory()->create(['name' => 'Asesi Alfa', 'user_id' => $asesiUser->id]);
        $applicantB = Applicant::factory()->create(['name' => 'Asesi Beta']);

        $registrationA = Registration::factory()->create([
            'applicant_id' => $applicantA->id,
            'mitra_id' => $mitraA->id,
            'tuk_id' => $tukA->id,
            'scheme_id' => $scheme->id,
            'status' => RegistrationStatus::Verified,
            'registered_at' => now(),
        ]);
        $registrationB = Registration::factory()->create([
            'applicant_id' => $applicantB->id,
            'mitra_id' => $mitraB->id,
            'tuk_id' => $tukB->id,
            'scheme_id' => $scheme->id,
            'status' => RegistrationStatus::Submitted,
            'registered_at' => now(),
        ]);

        Apl01Form::factory()->create([
            'registration_id' => $registrationA->id,
            'status' => FormStatus::Approved,
            'submitted_at' => now(),
        ]);
        Apl02Form::factory()->create([
            'registration_id' => $registrationA->id,
            'status' => Apl02Status::Accepted,
            'submitted_at' => now(),
        ]);
        Apl01Document::create([
            'registration_id' => $registrationA->id,
            'document_type' => 'ktp',
            'title' => 'Kartu Tanda Penduduk',
            'file_path' => 'documents/ktp.pdf',
            'original_name' => 'ktp.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'is_current' => true,
            'status' => DocumentStatus::Valid,
        ]);

        $assessorUser = User::factory()->withRole(UserRole::Asesor)->create(['name' => 'Asesor Alfa']);
        $assessorA = Assessor::factory()->create([
            'user_id' => $assessorUser->id,
            'mitra_id' => $mitraA->id,
            'tuk_id' => $tukA->id,
            'name' => 'Asesor Alfa',
        ]);
        $assessorB = Assessor::factory()->create([
            'mitra_id' => $mitraB->id,
            'tuk_id' => $tukB->id,
            'name' => 'Asesor Beta',
        ]);

        $scheduleA = AssessmentSchedule::factory()->create([
            'tuk_id' => $tukA->id,
            'scheme_id' => $scheme->id,
            'assessment_date' => now()->addDay()->toDateString(),
            'status' => ScheduleStatus::Scheduled,
        ]);
        $scheduleB = AssessmentSchedule::factory()->create([
            'tuk_id' => $tukB->id,
            'scheme_id' => $scheme->id,
            'assessment_date' => now()->addDay()->toDateString(),
            'status' => ScheduleStatus::Scheduled,
        ]);

        ScheduleApplicant::create([
            'assessment_schedule_id' => $scheduleA->id,
            'registration_id' => $registrationA->id,
            'applicant_id' => $applicantA->id,
            'status' => ScheduleApplicantStatus::Scheduled,
        ]);
        ScheduleApplicant::create([
            'assessment_schedule_id' => $scheduleB->id,
            'registration_id' => $registrationB->id,
            'applicant_id' => $applicantB->id,
            'status' => ScheduleApplicantStatus::Scheduled,
        ]);

        ScheduleAssessor::create([
            'assessment_schedule_id' => $scheduleA->id,
            'assessor_id' => $assessorA->id,
            'role' => 'lead',
            'assigned_at' => now(),
        ]);
        ScheduleAssessor::create([
            'assessment_schedule_id' => $scheduleB->id,
            'assessor_id' => $assessorB->id,
            'role' => 'lead',
            'assigned_at' => now(),
        ]);

        $assessmentA = Assessment::factory()->create([
            'registration_id' => $registrationA->id,
            'assessment_schedule_id' => $scheduleA->id,
            'assessor_id' => $assessorA->id,
            'status' => AssessmentStatus::Closed,
            'started_at' => now(),
            'closed_at' => now(),
        ]);
        $assessmentB = Assessment::factory()->create([
            'registration_id' => $registrationB->id,
            'assessment_schedule_id' => $scheduleB->id,
            'assessor_id' => $assessorB->id,
            'status' => AssessmentStatus::InProgress,
            'started_at' => now(),
        ]);

        AssessmentResult::create([
            'assessment_id' => $assessmentA->id,
            'result' => CompetencyResult::Competent,
            'assessed_by' => $assessorA->id,
            'assessed_at' => now(),
        ]);
        AssessmentResult::create([
            'assessment_id' => $assessmentB->id,
            'result' => CompetencyResult::NotYetCompetent,
            'assessed_by' => $assessorB->id,
            'assessed_at' => now(),
        ]);

        AssessorRecommendation::create([
            'assessment_id' => $assessmentA->id,
            'assessor_id' => $assessorA->id,
            'recommendation' => RecommendationStatus::Competent,
            'summary' => 'Memenuhi seluruh kriteria.',
            'submitted_at' => now(),
        ]);

        $decisionA = CertificationDecision::factory()->competent()->create([
            'registration_id' => $registrationA->id,
            'assessment_id' => $assessmentA->id,
            'decided_at' => now(),
        ]);
        CertificationDecision::factory()->notYetCompetent()->create([
            'registration_id' => $registrationB->id,
            'assessment_id' => $assessmentB->id,
            'decided_at' => now(),
        ]);

        Certificate::create([
            'certificate_number' => 'CERT-TEST-ALFA',
            'certification_decision_id' => $decisionA->id,
            'registration_id' => $registrationA->id,
            'applicant_id' => $applicantA->id,
            'scheme_id' => $scheme->id,
            'status' => CertificateStatus::Issued,
            'issued_at' => now(),
            'valid_from' => now()->toDateString(),
            'valid_until' => now()->addYears(3)->toDateString(),
        ]);

        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $mitraA->id]);

        return [
            'scheme' => $scheme,
            'mitraA' => $mitraA,
            'mitraB' => $mitraB,
            'tukA' => $tukA,
            'tukB' => $tukB,
            'applicantA' => $applicantA,
            'applicantB' => $applicantB,
            'registrationA' => $registrationA,
            'registrationB' => $registrationB,
            'assessorA' => $assessorA,
            'assessorB' => $assessorB,
            'assessorUser' => $assessorUser,
            'asesiUser' => $asesiUser,
            'adminMitra' => $adminMitra,
            'superadmin' => User::factory()->withRole(UserRole::Superadmin)->create(),
        ];
    }

    /**
     * @param  array<string, string>  $query
     */
    private function range(array $query): DateRange
    {
        return DateRange::fromRequest(Request::create('/dashboard', 'GET', $query));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function kpiValue(array $data, string $label): mixed
    {
        foreach ($data['kpis'] as $kpi) {
            if ($kpi['label'] === $label) {
                return $kpi['value'];
            }
        }

        $this->fail("KPI [{$label}] tidak ditemukan.");
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function chart(array $data, string $title): array
    {
        foreach ($data['charts'] as $chart) {
            if ($chart['title'] === $title) {
                return $chart;
            }
        }

        $this->fail("Chart [{$title}] tidak ditemukan.");
    }

    private function routeSuffix(UserRole $role): string
    {
        return match ($role) {
            UserRole::Superadmin => 'superadmin',
            UserRole::AdminLsp => 'admin-lsp',
            UserRole::Direktur => 'direktur',
            UserRole::AdminMitra => 'admin-mitra',
            UserRole::AdminTuk => 'admin-tuk',
            UserRole::Asesor => 'asesor',
            UserRole::Asesi => 'asesi',
        };
    }

    private function makeUserForRole(UserRole $role): User
    {
        $attributes = [];

        if ($role === UserRole::AdminMitra) {
            $attributes['mitra_id'] = Mitra::factory()->create()->id;
        }

        if ($role === UserRole::AdminTuk) {
            $attributes['tuk_id'] = Tuk::factory()->create()->id;
        }

        $user = User::factory()->withRole($role)->create($attributes);

        if ($role === UserRole::Asesor) {
            Assessor::factory()->create(['user_id' => $user->id]);
        }

        if ($role === UserRole::Asesi) {
            Applicant::factory()->create(['user_id' => $user->id]);
        }

        return $user;
    }
}
