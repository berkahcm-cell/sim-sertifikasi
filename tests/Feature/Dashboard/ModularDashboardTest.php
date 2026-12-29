<?php

namespace Tests\Feature\Dashboard;

use App\Enums\AssessmentStatus;
use App\Enums\CertificateStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Services\Dashboard\DashboardOverviewService;
use App\Support\Navigation\ModuleRegistry;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ModularDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_dashboard_modular_opens_for_all_seven_roles(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = $this->makeUserForRole($role);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Modul Layanan')
                ->assertSee('Ringkasan Data Aktual')
                ->assertSee('Total Asesi')
                ->assertSee('Pendaftaran Aktif')
                ->assertSee('Uji Kompetensi Berlangsung')
                ->assertSee('Sertifikat Terbit')
                ->assertSee(route('dashboard.modules.search'));
        }
    }

    public function test_dashboard_cards_and_sidebar_only_expose_permitted_modules(): void
    {
        $mitra = Mitra::factory()->create();
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $mitra->id]);
        $superadmin = User::factory()->withRole(UserRole::Superadmin)->create();

        $this->actingAs($adminMitra)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Data Master')
            ->assertSee('Data Peserta')
            ->assertDontSee(route('users.index'))
            ->assertDontSee(route('roles.index'))
            ->assertDontSee(route('permissions.index'))
            ->assertDontSee('Komunikasi WhatsApp');

        $this->actingAs($superadmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Administrasi Sistem')
            ->assertSee('Audit Log')
            ->assertSee(route('users.index'))
            ->assertSee(route('roles.index'));
    }

    public function test_every_registered_submodule_has_a_real_route_and_group_page(): void
    {
        $superadmin = User::factory()->withRole(UserRole::Superadmin)->create();
        $registry = app(ModuleRegistry::class);

        foreach ($registry->config()['items'] as $key => $item) {
            if (($item['available'] ?? true) && ! empty($item['route'])) {
                $this->assertTrue(Route::has($item['route']), "Route untuk item {$key} tidak ditemukan.");
            }
        }

        foreach ($registry->groupsFor($superadmin) as $group) {
            foreach ($group['items'] as $item) {
                $this->assertFalse($item['disabled']);
                $this->assertNotEmpty($item['url']);
                $this->assertNotSame('#', $item['url']);
            }

            $this->actingAs($superadmin)
                ->get($group['url'])
                ->assertOk()
                ->assertSee($group['label']);
        }
    }

    public function test_module_search_is_permission_filtered_and_returns_valid_routes(): void
    {
        $mitra = Mitra::factory()->create();
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $mitra->id]);
        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $superadmin = User::factory()->withRole(UserRole::Superadmin)->create();

        $this->actingAs($superadmin)
            ->get(route('dashboard.modules.search', ['q' => 'invoice']))
            ->assertOk()
            ->assertSee('Invoice')
            ->assertSee(route('admin.invoices.index'));

        $this->actingAs($adminMitra)
            ->get(route('dashboard.modules.search', ['q' => 'whatsapp']))
            ->assertOk()
            ->assertSee('Tidak ada modul yang cocok')
            ->assertDontSee(route('whatsapp.dashboard'));

        $this->actingAs($asesi)
            ->get(route('dashboard.modules.search', ['q' => 'laporan keuangan']))
            ->assertOk()
            ->assertSee('Tidak ada modul yang cocok')
            ->assertDontSee(route('admin.reports.finance.index'));
    }

    public function test_direct_group_url_is_forbidden_without_permission_and_unknown_group_is_404(): void
    {
        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $mitra = Mitra::factory()->create();
        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $mitra->id]);
        $superadmin = User::factory()->withRole(UserRole::Superadmin)->create();

        $this->actingAs($asesi)
            ->get(route('dashboard.modules.show', ['group' => 'administrasi-sistem']))
            ->assertForbidden();

        $this->actingAs($adminMitra)
            ->get(route('dashboard.modules.show', ['group' => 'komunikasi-whatsapp']))
            ->assertForbidden();

        $this->actingAs($superadmin)
            ->get(route('dashboard.modules.show', ['group' => 'tidak-ada']))
            ->assertNotFound();

        $this->actingAs($superadmin)
            ->get(route('dashboard.modules.show', ['group' => 'administrasi-sistem']))
            ->assertOk()
            ->assertSee('Pengguna')
            ->assertSee('Audit Log')
            ->assertSee('Dalam Pengembangan');
    }

    public function test_stats_are_actual_and_scoped_for_mitra_tuk_asesor_and_asesi(): void
    {
        $scenario = $this->scenario();
        $service = app(DashboardOverviewService::class);

        $expectations = [
            [$scenario['superadmin'], ['Total Asesi' => 2, 'Pendaftaran Aktif' => 2, 'Uji Kompetensi Berlangsung' => 1, 'Sertifikat Terbit' => 1]],
            [$scenario['adminMitra'], ['Total Asesi' => 1, 'Pendaftaran Aktif' => 1, 'Uji Kompetensi Berlangsung' => 1, 'Sertifikat Terbit' => 1]],
            [$scenario['adminTuk'], ['Total Asesi' => 1, 'Pendaftaran Aktif' => 1, 'Uji Kompetensi Berlangsung' => 1, 'Sertifikat Terbit' => 1]],
            [$scenario['asesorUser'], ['Total Asesi' => 1, 'Pendaftaran Aktif' => 1, 'Uji Kompetensi Berlangsung' => 1, 'Sertifikat Terbit' => 1]],
            [$scenario['asesiUser'], ['Total Asesi' => 1, 'Pendaftaran Aktif' => 1, 'Uji Kompetensi Berlangsung' => 1, 'Sertifikat Terbit' => 1]],
        ];

        foreach ($expectations as [$user, $expected]) {
            $stats = collect($service->for($user)['stats'])->pluck('value', 'label')->all();

            foreach ($expected as $label => $value) {
                $this->assertSame($value, $stats[$label], "Statistik {$label} tidak sesuai untuk {$user->roleLabel()}.");
            }
        }

        $this->actingAs($scenario['adminMitra'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Asesi Alfa')
            ->assertDontSee('Asesi Beta');

        $this->actingAs($scenario['adminTuk'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('TUK Alfa')
            ->assertDontSee('Asesi Beta')
            ->assertDontSee('TUK Beta');

        $this->actingAs($scenario['asesorUser'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Asesi Alfa')
            ->assertDontSee('Asesi Beta');

        $this->actingAs($scenario['asesiUser'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Asesi Alfa')
            ->assertDontSee('Asesi Beta');
    }

    public function test_existing_module_pages_are_not_broken(): void
    {
        $superadmin = User::factory()->withRole(UserRole::Superadmin)->create();

        foreach (['schemes.index', 'competency-units.index', 'applicants.index', 'registrations.index', 'admin.reports.dashboard'] as $routeName) {
            $this->actingAs($superadmin)->get(route($routeName))->assertOk();
        }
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

    /**
     * @return array<string, mixed>
     */
    private function scenario(): array
    {
        $scheme = Scheme::factory()->create(['name' => 'Skema Modular']);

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

        $asesorUser = User::factory()->withRole(UserRole::Asesor)->create(['name' => 'Asesor Alfa']);
        $assessorA = Assessor::factory()->create([
            'user_id' => $asesorUser->id,
            'mitra_id' => $mitraA->id,
            'tuk_id' => $tukA->id,
            'name' => 'Asesor Alfa',
        ]);
        $assessorB = Assessor::factory()->create([
            'mitra_id' => $mitraB->id,
            'tuk_id' => $tukB->id,
            'name' => 'Asesor Beta',
        ]);

        Assessment::factory()->create([
            'registration_id' => $registrationA->id,
            'assessor_id' => $assessorA->id,
            'status' => AssessmentStatus::InProgress,
            'started_at' => now(),
        ]);
        Assessment::factory()->create([
            'registration_id' => $registrationB->id,
            'assessor_id' => $assessorB->id,
            'status' => AssessmentStatus::Closed,
            'started_at' => now(),
            'closed_at' => now(),
        ]);

        $decisionA = CertificationDecision::factory()->competent()->create([
            'registration_id' => $registrationA->id,
            'decided_at' => now(),
        ]);

        Certificate::create([
            'certificate_number' => 'CERT-MODULAR-ALFA',
            'certification_decision_id' => $decisionA->id,
            'registration_id' => $registrationA->id,
            'applicant_id' => $applicantA->id,
            'scheme_id' => $scheme->id,
            'status' => CertificateStatus::Issued,
            'issued_at' => now(),
            'valid_from' => now()->toDateString(),
            'valid_until' => now()->addYears(3)->toDateString(),
        ]);

        return [
            'superadmin' => User::factory()->withRole(UserRole::Superadmin)->create(),
            'adminMitra' => User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $mitraA->id]),
            'adminTuk' => User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $tukA->id]),
            'asesorUser' => $asesorUser,
            'asesiUser' => $asesiUser,
        ];
    }
}
