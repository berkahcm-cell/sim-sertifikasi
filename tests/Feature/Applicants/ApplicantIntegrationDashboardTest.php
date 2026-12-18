<?php

namespace Tests\Feature\Applicants;

use App\Enums\ApplicantProfileStatus;
use App\Enums\CertificateStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Services\ApplicantHistoryService;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Services\Dashboard\AdminLspDashboardService;
use App\Services\Dashboard\DateRange;
use App\Support\Rbac\PermissionCatalog;
use App\Support\Rbac\RolePermissionMatrix;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ApplicantIntegrationDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        Cache::flush();
    }

    public function test_certification_history_is_aggregated_live_and_certificate_statuses_are_effective(): void
    {
        $mitra = Mitra::factory()->create(['name' => 'Mitra Riwayat']);
        $tuk = Tuk::factory()->create(['mitra_id' => $mitra->id, 'name' => 'TUK Riwayat']);
        $scheme = Scheme::factory()->create(['name' => 'Skema Riwayat', 'code' => 'SKM-RWT-001']);
        $applicant = Applicant::factory()->create(['name' => 'Asesi Riwayat']);
        $registration = Registration::factory()->create([
            'applicant_id' => $applicant->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'scheme_id' => $scheme->id,
            'status' => RegistrationStatus::Verified,
        ]);

        $expected = [
            ['status' => CertificateStatus::Issued, 'attrs' => [], 'effective' => 'issued', 'label' => 'Diterbitkan'],
            ['status' => CertificateStatus::Active, 'attrs' => [], 'effective' => 'active', 'label' => 'Aktif'],
            ['status' => CertificateStatus::Suspended, 'attrs' => [], 'effective' => 'suspended', 'label' => 'Ditangguhkan'],
            ['status' => CertificateStatus::Revoked, 'attrs' => ['revoked_at' => now()], 'effective' => 'revoked', 'label' => 'Dicabut'],
            ['status' => CertificateStatus::Expired, 'attrs' => [], 'effective' => 'expired', 'label' => 'Kedaluwarsa'],
            ['status' => CertificateStatus::Issued, 'attrs' => ['metadata' => ['replaced_by' => 999]], 'effective' => 'replaced', 'label' => 'Digantikan'],
            ['status' => CertificateStatus::NotIssued, 'attrs' => [], 'effective' => 'not_issued', 'label' => 'Belum Diterbitkan'],
        ];

        $service = app(ApplicantHistoryService::class);
        $index = 0;

        foreach ($expected as $case) {
            $index++;
            $decision = CertificationDecision::factory()->competent()->create([
                'registration_id' => $registration->id,
                'version_number' => $index,
                'is_current' => $index === count($expected),
            ]);
            $certificate = Certificate::query()->create(array_merge([
                'certificate_number' => 'CERT-RWT-'.$index,
                'certification_decision_id' => $decision->id,
                'registration_id' => $registration->id,
                'applicant_id' => $applicant->id,
                'scheme_id' => $scheme->id,
                'status' => $case['status'],
                'issued_at' => now(),
                'valid_from' => now()->toDateString(),
                'valid_until' => now()->addYears(3)->toDateString(),
                'verification_code' => 'VER-RWT-'.$index,
                'metadata' => ['source' => 'test'],
            ], $case['attrs']));

            $effective = $service->effectiveCertificate($certificate);
            $this->assertSame($case['effective'], $effective['status']);
            $this->assertSame($case['label'], $effective['label']);
        }

        $history = $service->for($applicant);
        $this->assertCount(1, $history['registrations']);
        $this->assertSame('Skema Riwayat', $history['registrations'][0]['scheme']);
        $this->assertSame('Mitra Riwayat', $history['registrations'][0]['mitra']);
        $this->assertSame('TUK Riwayat', $history['registrations'][0]['tuk']);
        $this->assertCount(7, $history['certificates']);
        $this->assertCount(7, $history['registrations'][0]['certificates']);
        $this->assertNotEmpty($history['timeline']);
        $this->assertContains('certificate', array_column($history['timeline'], 'type'));

        // Riwayat diagregasi langsung: pendaftaran baru langsung tampak tanpa salinan data.
        $newRegistration = Registration::factory()->create([
            'applicant_id' => $applicant->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'scheme_id' => $scheme->id,
            'status' => RegistrationStatus::Submitted,
        ]);

        $refreshed = $service->for($applicant);
        $this->assertCount(2, $refreshed['registrations']);
        $this->assertContains($newRegistration->id, array_column($refreshed['registrations'], 'registration_id'));
        $this->assertFalse(Schema::hasColumn('applicants', 'registration_number'));
        $this->assertFalse(Schema::hasColumn('applicants', 'certificate_number'));
    }

    public function test_admin_lsp_dashboard_includes_applicant_kpis_charts_table_and_masked_nik(): void
    {
        $admin = $this->user(UserRole::AdminLsp);
        $mitraA = Mitra::factory()->create(['name' => 'Mitra Dashboard A']);
        $mitraB = Mitra::factory()->create(['name' => 'Mitra Dashboard B']);
        $schemeA = Scheme::factory()->create(['name' => 'Skema Dashboard A']);
        $schemeB = Scheme::factory()->create(['name' => 'Skema Dashboard B']);

        $complete = Applicant::factory()->create([
            'name' => 'Asesi Lengkap Dashboard',
            'nik' => '3201010101010021',
            'profile_status' => ApplicantProfileStatus::Complete,
            'is_active' => true,
        ]);
        $verified = Applicant::factory()->create([
            'name' => 'Asesi Terverifikasi Dashboard',
            'nik' => '3201010101010022',
            'profile_status' => ApplicantProfileStatus::Verified,
            'is_active' => true,
        ]);
        $incomplete = Applicant::factory()->create([
            'name' => 'Asesi Belum Lengkap Dashboard',
            'profile_status' => ApplicantProfileStatus::Incomplete,
            'is_active' => true,
        ]);
        $revision = Applicant::factory()->create([
            'name' => 'Asesi Revisi Dashboard',
            'profile_status' => ApplicantProfileStatus::NeedsRevision,
            'is_active' => true,
        ]);
        $inactive = Applicant::factory()->create([
            'name' => 'Asesi Nonaktif Dashboard',
            'profile_status' => ApplicantProfileStatus::Inactive,
            'is_active' => false,
        ]);

        Registration::factory()->create(['applicant_id' => $complete->id, 'scheme_id' => $schemeA->id, 'mitra_id' => $mitraA->id]);
        Registration::factory()->create(['applicant_id' => $verified->id, 'scheme_id' => $schemeA->id, 'mitra_id' => $mitraB->id]);
        Registration::factory()->create(['applicant_id' => $incomplete->id, 'scheme_id' => $schemeB->id, 'mitra_id' => $mitraA->id]);
        Registration::factory()->create(['applicant_id' => $revision->id, 'scheme_id' => $schemeB->id, 'mitra_id' => $mitraA->id]);
        // Asesi nonaktif belum memiliki pendaftaran.

        $range = DateRange::fromRequest(Request::create('/dashboard/admin-lsp', 'GET', ['filter' => 'this_year']));
        $data = app(AdminLspDashboardService::class)->data($admin, $range);
        $stats = $data['applicants'];

        $this->assertSame(5, $stats['total']);
        $this->assertSame(5, $stats['new_in_range']);
        $this->assertSame(2, $stats['complete_profiles']);
        $this->assertSame(1, $stats['incomplete_profiles']);
        $this->assertSame(1, $stats['awaiting_verification']);
        $this->assertSame(1, $stats['needs_revision']);
        $this->assertSame(4, $stats['active']);
        $this->assertSame(5, array_sum($stats['monthly']['data']));

        $byScheme = collect($stats['by_scheme'])->pluck('count', 'label')->all();
        $this->assertSame(2, $byScheme['Skema Dashboard A']);
        $this->assertSame(2, $byScheme['Skema Dashboard B']);

        $byMitra = collect($stats['by_mitra'])->pluck('count', 'label')->all();
        $this->assertSame(3, $byMitra['Mitra Dashboard A']);
        $this->assertSame(1, $byMitra['Mitra Dashboard B']);

        $kpiLabels = array_column($data['kpis'], 'label');
        foreach ([
            'Total Asesi', 'Asesi Baru Bulan Ini', 'Profil Lengkap', 'Profil Belum Lengkap',
            'Menunggu Verifikasi Profil', 'Profil Perlu Revisi', 'Asesi Aktif',
        ] as $label) {
            $this->assertContains($label, $kpiLabels);
        }

        $chartTitles = array_column($data['charts'], 'title');
        $this->assertContains('Pendaftaran Asesi per Bulan', $chartTitles);
        $this->assertContains('Asesi per Skema', $chartTitles);
        $this->assertContains('Asesi per Mitra', $chartTitles);

        $tableTitles = array_column($data['tables'], 'title');
        $this->assertContains('Asesi Terbaru', $tableTitles);
        $this->assertContains('Master Asesi', array_column($data['quick_actions'], 'label'));

        $response = $this->actingAs($admin)->get(route('dashboard.admin-lsp', ['filter' => 'this_year']));
        $response->assertOk()
            ->assertSee('Total Asesi')
            ->assertSee('Asesi Baru Bulan Ini')
            ->assertSee('Menunggu Verifikasi Profil')
            ->assertSee('Pendaftaran Asesi per Bulan')
            ->assertSee('Asesi per Skema')
            ->assertSee('Asesi per Mitra')
            ->assertSee('Asesi Terbaru')
            ->assertSee('Master Asesi')
            ->assertSee('Asesi Lengkap Dashboard')
            ->assertSee('************0021')
            ->assertDontSee('3201010101010021');

        // Dashboard Admin LSP tetap dibatasi role.
        foreach ([UserRole::AdminMitra, UserRole::AdminTuk, UserRole::Asesor, UserRole::Asesi, UserRole::Direktur] as $role) {
            $attributes = [];
            if ($role === UserRole::AdminMitra) {
                $attributes['mitra_id'] = $mitraA->id;
            }
            $otherUser = $this->user($role, $attributes);
            $this->actingAs($otherUser)->get(route('dashboard.admin-lsp'))->assertForbidden();
        }
    }

    public function test_applicant_permissions_exist_in_catalog_and_role_matrix_is_least_privilege(): void
    {
        $applicantPermissions = [
            'applicants.view', 'applicants.view_all', 'applicants.create', 'applicants.update',
            'applicants.update_identity', 'applicants.verify', 'applicants.reject_revision',
            'applicants.manage_documents', 'applicants.export', 'applicants.import',
            'applicants.view_history',
        ];

        $catalog = PermissionCatalog::all();
        foreach ($applicantPermissions as $permission) {
            $this->assertContains($permission, $catalog);
            $this->assertArrayHasKey($permission, PermissionCatalog::groups()['applicants']['permissions']);
        }

        $matrix = RolePermissionMatrix::all();
        $roleApplicants = [];

        foreach ($matrix as $role => $permissions) {
            $roleApplicants[$role] = array_values(array_intersect($permissions, $applicantPermissions));
        }

        $this->assertEqualsCanonicalizing($applicantPermissions, $roleApplicants['superadmin']);
        $this->assertEqualsCanonicalizing($applicantPermissions, $roleApplicants['admin_lsp']);
        $this->assertEqualsCanonicalizing(['applicants.view', 'applicants.view_all', 'applicants.export', 'applicants.view_history'], $roleApplicants['direktur']);
        $this->assertEqualsCanonicalizing(['applicants.view', 'applicants.create', 'applicants.update', 'applicants.manage_documents', 'applicants.export', 'applicants.view_history'], $roleApplicants['admin_mitra']);
        $this->assertEqualsCanonicalizing(['applicants.view', 'applicants.view_history'], $roleApplicants['admin_tuk']);
        $this->assertEqualsCanonicalizing(['applicants.view', 'applicants.view_history'], $roleApplicants['asesor']);
        $this->assertEqualsCanonicalizing(['applicants.view', 'applicants.update', 'applicants.manage_documents', 'applicants.view_history'], $roleApplicants['asesi']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function user(UserRole $role, array $attributes = []): User
    {
        return User::factory()->withRole($role)->create($attributes);
    }
}
