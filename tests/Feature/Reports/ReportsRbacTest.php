<?php

namespace Tests\Feature\Reports;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Reports\Support\ReportCatalog;
use App\Support\Rbac\MenuBuilder;
use App\Support\Rbac\PermissionCatalog;
use App\Support\Rbac\RolePermissionMatrix;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ReportsRbacTest extends ReportsTestCase
{
    /**
     * @return list<array<string, mixed>>
     */
    private function sidebarReportItems(User $user): array
    {
        $sections = app(MenuBuilder::class)->for($user);
        $group = collect($sections)->firstWhere('label', 'Laporan dan Rekapitulasi');

        return $group['items'] ?? [];
    }

    private function revokeRolePermission(string $roleName, string $permission): void
    {
        Role::findByName($roleName, 'web')->revokePermissionTo($permission);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_guest_is_redirected_to_login_for_report_pages_and_exports(): void
    {
        $this->get(route('admin.reports.dashboard'))->assertRedirect(route('login'));
        $this->get($this->reportUrl('applicants', $this->range()))->assertRedirect(route('login'));
        $this->get($this->exportUrl('applicants', $this->range(['format' => 'csv'])))->assertRedirect(route('login'));
    }

    public function test_asesi_has_no_access_to_internal_reports_exports_or_history(): void
    {
        $this->actingAs($this->asesiUser)
            ->get(route('admin.reports.dashboard', $this->range()))
            ->assertForbidden();

        foreach (ReportCatalog::keys() as $key) {
            $this->actingAs($this->asesiUser)
                ->get($this->reportUrl($key, $this->range()))
                ->assertForbidden();

            $this->actingAs($this->asesiUser)
                ->get($this->exportUrl($key, $this->range(['format' => 'csv'])))
                ->assertForbidden();
        }

        $this->actingAs($this->asesiUser)->get(route('admin.reports.exports.index'))->assertForbidden();
        $this->assertSame([], $this->sidebarReportItems($this->asesiUser));

        $this->actingAs($this->asesiUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Laporan dan Rekapitulasi');
    }

    public function test_admin_mitra_can_only_open_scoped_reports_and_cannot_open_finance_or_decisions(): void
    {
        $allowed = ['applicants', 'registrations', 'apl01', 'apl02', 'mitras', 'tuks', 'assessments', 'certificates'];
        $forbidden = ['assessors', 'decisions', 'finance', 'finance_invoices', 'finance_payments'];

        $this->actingAs($this->adminMitra)
            ->get(route('admin.reports.dashboard', $this->range()))
            ->assertOk();

        foreach ($allowed as $key) {
            $this->actingAs($this->adminMitra)
                ->get($this->reportUrl($key, $this->range()))
                ->assertOk();

            $this->actingAs($this->adminMitra)
                ->get($this->exportUrl($key, $this->range(['format' => 'csv'])))
                ->assertOk();
        }

        foreach ($forbidden as $key) {
            $this->actingAs($this->adminMitra)
                ->get($this->reportUrl($key, $this->range()))
                ->assertForbidden();

            $this->actingAs($this->adminMitra)
                ->get($this->exportUrl($key, $this->range(['format' => 'csv'])))
                ->assertForbidden();
        }

        $this->actingAs($this->adminMitra)->get(route('admin.reports.exports.index'))->assertForbidden();

        $items = $this->sidebarReportItems($this->adminMitra);
        $this->assertCount(9, $items);
        $labels = array_column($items, 'label');
        $this->assertContains('Dashboard Laporan', $labels);
        $this->assertContains('Laporan Sertifikat', $labels);
        $this->assertNotContains('Laporan Asesor', $labels);
        $this->assertNotContains('Laporan Keputusan Sertifikasi', $labels);
        $this->assertNotContains('Laporan Keuangan', $labels);
    }

    public function test_admin_tuk_can_only_open_scoped_reports_and_cannot_open_finance_or_decisions(): void
    {
        $allowed = ['applicants', 'registrations', 'apl01', 'apl02', 'mitras', 'tuks', 'assessments', 'certificates'];
        $forbidden = ['assessors', 'decisions', 'finance', 'finance_invoices', 'finance_payments'];

        $this->actingAs($this->adminTuk)
            ->get(route('admin.reports.dashboard', $this->range()))
            ->assertOk();

        foreach ($allowed as $key) {
            $this->actingAs($this->adminTuk)
                ->get($this->reportUrl($key, $this->range()))
                ->assertOk();
        }

        foreach ($forbidden as $key) {
            $this->actingAs($this->adminTuk)
                ->get($this->reportUrl($key, $this->range()))
                ->assertForbidden();
        }

        $this->actingAs($this->adminTuk)->get(route('admin.reports.exports.index'))->assertForbidden();

        $items = $this->sidebarReportItems($this->adminTuk);
        $this->assertCount(9, $items);
        $labels = array_column($items, 'label');
        $this->assertContains('Laporan TUK', $labels);
        $this->assertNotContains('Laporan Asesor', $labels);
        $this->assertNotContains('Laporan Keputusan Sertifikasi', $labels);
        $this->assertNotContains('Laporan Keuangan', $labels);
    }

    public function test_asesor_can_only_open_assessor_and_assessment_reports(): void
    {
        foreach (['assessors', 'assessments'] as $key) {
            $this->actingAs($this->asesor1User)
                ->get($this->reportUrl($key, $this->range()))
                ->assertOk();

            $this->actingAs($this->asesor1User)
                ->get($this->exportUrl($key, $this->range(['format' => 'csv'])))
                ->assertOk();
        }

        foreach (['applicants', 'registrations', 'apl01', 'apl02', 'mitras', 'tuks', 'decisions', 'certificates', 'finance'] as $key) {
            $this->actingAs($this->asesor1User)
                ->get($this->reportUrl($key, $this->range()))
                ->assertForbidden();

            $this->actingAs($this->asesor1User)
                ->get($this->exportUrl($key, $this->range(['format' => 'csv'])))
                ->assertForbidden();
        }

        $this->actingAs($this->asesor1User)->get(route('admin.reports.exports.index'))->assertForbidden();

        $items = $this->sidebarReportItems($this->asesor1User);
        $this->assertCount(3, $items);
        $this->assertSame(
            ['Dashboard Laporan', 'Laporan Asesor', 'Laporan Asesmen'],
            array_column($items, 'label'),
        );
    }

    public function test_superadmin_and_direktur_have_full_report_access_and_sidebar_group(): void
    {
        foreach ([$this->superadmin, $this->direktur] as $user) {
            $this->actingAs($user)
                ->get(route('admin.reports.dashboard', $this->range()))
                ->assertOk();

            foreach (ReportCatalog::keys() as $key) {
                $this->actingAs($user)
                    ->get($this->reportUrl($key, $this->range()))
                    ->assertOk();
            }

            $this->actingAs($user)->get(route('admin.reports.exports.index'))->assertOk();

            $items = $this->sidebarReportItems($user);
            $this->assertCount(12, $items);
            $this->assertSame(
                [
                    'Dashboard Laporan',
                    'Laporan Asesi',
                    'Laporan Pendaftaran',
                    'Laporan APL-01',
                    'Laporan APL-02',
                    'Laporan Mitra',
                    'Laporan TUK',
                    'Laporan Asesor',
                    'Laporan Asesmen',
                    'Laporan Keputusan Sertifikasi',
                    'Laporan Sertifikat',
                    'Laporan Keuangan',
                ],
                array_column($items, 'label'),
            );
        }

        $this->actingAs($this->superadmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Laporan dan Rekapitulasi')
            ->assertSee('Dashboard Laporan')
            ->assertSee('Laporan Keuangan');
    }

    public function test_admin_mitra_data_and_filters_cannot_escape_own_scope(): void
    {
        $page = $this->actingAs($this->adminMitra)
            ->get($this->reportUrl('applicants', $this->range()))
            ->assertOk();

        $page->assertSee('Asesi Satu')->assertSee('Asesi Empat')->assertDontSee('Asesi Dua');

        $ownStats = $this->statsMap($page);
        $this->assertSame('2', $ownStats['Total Asesi']);

        $this->assertSame(2, count($this->rawRows(
            $this->actingAs($this->adminMitra)->get($this->reportUrl('applicants', $this->range()))->assertOk(),
        )));

        foreach (['scheme_id', 'mitra_id', 'tuk_id', 'assessor_id'] as $key => $outOfScope) {
            $value = match ($key) {
                0 => $this->scheme2->id,
                1 => $this->mitra2->id,
                2 => $this->tuk2->id,
                default => $this->assessor2->id,
            };

            $this->actingAs($this->adminMitra)
                ->get($this->reportUrl('applicants', $this->range([$outOfScope => $value])))
                ->assertForbidden();

            $this->actingAs($this->adminMitra)
                ->get($this->exportUrl('applicants', $this->range([$outOfScope => $value, 'format' => 'csv'])))
                ->assertForbidden();
        }

        $this->actingAs($this->adminMitra)
            ->get($this->reportUrl('applicants', $this->range([
                'scheme_id' => $this->scheme1->id,
                'mitra_id' => $this->mitra1->id,
                'tuk_id' => $this->tuk1->id,
                'assessor_id' => $this->assessor1->id,
            ])))
            ->assertOk();

        $registrations = $this->actingAs($this->adminMitra)
            ->get($this->reportUrl('registrations', $this->range()))
            ->assertOk();
        $this->assertSame('3', $this->statsMap($registrations)['Total Pendaftaran']);
        $this->assertSame(
            ['REG-004', 'REG-003', 'REG-001'],
            array_column($this->rawRows($registrations), 'registration_number'),
        );

        $finance = $this->actingAs($this->adminMitra)
            ->get($this->reportUrl('finance', $this->range()))
            ->assertForbidden();
        $this->assertSame(403, $finance->getStatusCode());
    }

    public function test_admin_tuk_data_and_filters_cannot_escape_own_scope(): void
    {
        $page = $this->actingAs($this->adminTuk)
            ->get($this->reportUrl('tuks', $this->range()))
            ->assertOk();

        $page->assertSee('TUK Alfa')->assertDontSee('TUK Beta');
        $this->assertSame('1', $this->statsMap($page)['Total TUK']);

        $this->assertSame(2, count($this->rawRows(
            $this->actingAs($this->adminTuk)->get($this->reportUrl('applicants', $this->range()))->assertOk(),
        )));

        foreach ([
            'scheme_id' => $this->scheme2->id,
            'mitra_id' => $this->mitra2->id,
            'tuk_id' => $this->tuk2->id,
            'assessor_id' => $this->assessor2->id,
        ] as $filterKey => $value) {
            $this->actingAs($this->adminTuk)
                ->get($this->reportUrl('tuks', $this->range([$filterKey => $value])))
                ->assertForbidden();

            $this->actingAs($this->adminTuk)
                ->get($this->exportUrl('tuks', $this->range([$filterKey => $value, 'format' => 'csv'])))
                ->assertForbidden();
        }

        $this->actingAs($this->adminTuk)
            ->get($this->reportUrl('tuks', $this->range(['tuk_id' => $this->tuk1->id, 'mitra_id' => $this->mitra1->id])))
            ->assertOk();
    }

    public function test_asesor_scope_limits_assessors_assessments_and_filters(): void
    {
        $assessors = $this->actingAs($this->asesor1User)
            ->get($this->reportUrl('assessors', $this->range()))
            ->assertOk()
            ->assertSee('Asesor Satu')
            ->assertDontSee('Asesor Dua');

        $this->assertSame('1', $this->statsMap($assessors)['Total Asesor']);
        $assessorRows = $this->rawRows($assessors);
        $this->assertCount(1, $assessorRows);
        $this->assertSame('Asesor Satu', $assessorRows[0]['name']);

        $assessments = $this->actingAs($this->asesor1User)
            ->get($this->reportUrl('assessments', $this->range()))
            ->assertOk()
            ->assertSee('ASE-001')
            ->assertDontSee('ASE-002');

        $assessmentRows = $this->rawRows($assessments);
        $this->assertCount(1, $assessmentRows);
        $this->assertSame('ASE-001', $assessmentRows[0]['execution_number']);

        foreach ([
            'assessor_id' => $this->assessor2->id,
            'scheme_id' => $this->scheme2->id,
            'mitra_id' => $this->mitra1->id,
            'tuk_id' => $this->tuk2->id,
        ] as $filterKey => $value) {
            $this->actingAs($this->asesor1User)
                ->get($this->reportUrl('assessments', $this->range([$filterKey => $value])))
                ->assertForbidden();
        }

        $this->actingAs($this->asesor1User)
            ->get($this->reportUrl('assessments', $this->range([
                'assessor_id' => $this->assessor1->id,
                'scheme_id' => $this->scheme1->id,
                'tuk_id' => $this->tuk1->id,
            ])))
            ->assertOk();
    }

    public function test_nonexistent_filter_ids_abort_403_even_for_superadmin(): void
    {
        foreach (['scheme_id', 'mitra_id', 'tuk_id', 'assessor_id'] as $filterKey) {
            $this->actingAs($this->superadmin)
                ->get($this->reportUrl('applicants', $this->range([$filterKey => 999999])))
                ->assertForbidden();
        }

        $this->actingAs($this->adminLsp)
            ->get($this->reportUrl('applicants', $this->range(['mitra_id' => 999999])))
            ->assertForbidden();
    }

    public function test_revoking_report_permissions_blocks_routes_cards_and_sidebar_items(): void
    {
        $this->revokeRolePermission(UserRole::AdminLsp->value, 'reports.finance.view');

        $adminLsp = User::query()->findOrFail($this->adminLsp->id);

        $this->actingAs($adminLsp)
            ->get($this->reportUrl('finance', $this->range()))
            ->assertForbidden();

        $this->actingAs($adminLsp)
            ->get($this->exportUrl('finance_invoices', $this->range(['format' => 'csv'])))
            ->assertForbidden();

        $dashboard = $this->actingAs($adminLsp)
            ->get(route('admin.reports.dashboard', $this->range()))
            ->assertOk();
        $this->assertCount(10, (array) $dashboard->viewData('cards'));

        $labels = array_column($this->sidebarReportItems($adminLsp), 'label');
        $this->assertNotContains('Laporan Keuangan', $labels);

        $this->revokeRolePermission(UserRole::Direktur->value, 'reports.export.csv');
        $direktur = User::query()->findOrFail($this->direktur->id);

        $this->actingAs($direktur)
            ->get($this->exportUrl('applicants', $this->range(['format' => 'csv'])))
            ->assertForbidden();

        $this->actingAs($direktur)
            ->get($this->exportUrl('applicants', $this->range(['format' => 'pdf'])))
            ->assertOk();

        $this->revokeRolePermission(UserRole::Asesor->value, 'reports.assessors.view');
        $asesor = User::query()->findOrFail($this->asesor1User->id);

        $this->actingAs($asesor)
            ->get($this->reportUrl('assessors', $this->range()))
            ->assertForbidden();

        $this->assertSame(['Dashboard Laporan', 'Laporan Asesmen'], array_column($this->sidebarReportItems($asesor), 'label'));
    }

    public function test_legacy_and_sprint_22_report_permissions_are_registered(): void
    {
        $catalog = PermissionCatalog::all();

        $this->assertContains('reports.view', $catalog);
        $this->assertContains('reports.export', $catalog);

        foreach ([
            'reports.dashboard.view',
            'reports.applicants.view',
            'reports.registrations.view',
            'reports.apl01.view',
            'reports.apl02.view',
            'reports.mitra.view',
            'reports.tuk.view',
            'reports.assessors.view',
            'reports.assessments.view',
            'reports.decisions.view',
            'reports.certificates.view',
            'reports.finance.view',
            'reports.export.pdf',
            'reports.export.xlsx',
            'reports.export.csv',
        ] as $permission) {
            $this->assertContains($permission, $catalog);
        }

        $matrix = RolePermissionMatrix::all();
        $this->assertContains('reports.view', $matrix[UserRole::AdminLsp->value]);
        $this->assertContains('reports.export', $matrix[UserRole::AdminLsp->value]);
        $this->assertContains('reports.view', $matrix[UserRole::AdminMitra->value]);
        $this->assertNotContains('reports.finance.view', $matrix[UserRole::AdminMitra->value]);
        $this->assertNotContains('reports.decisions.view', $matrix[UserRole::AdminTuk->value]);
        $this->assertContains('reports.assessors.view', $matrix[UserRole::Asesor->value]);
        $this->assertNotContains('reports.applicants.view', $matrix[UserRole::Asesor->value]);
        $this->assertNotContains('reports.dashboard.view', $matrix[UserRole::Asesi->value]);
    }
}
