<?php

namespace Tests\Feature\Reports;

use App\Modules\Reports\Support\ReportCatalog;

class ReportsSmokeTest extends ReportsTestCase
{
    public function test_superadmin_can_open_dashboard_and_every_report_page(): void
    {
        $this->actingAs($this->superadmin)
            ->get(route('admin.reports.dashboard', $this->range()))
            ->assertOk()
            ->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');

        foreach (ReportCatalog::keys() as $key) {
            $response = $this->actingAs($this->superadmin)
                ->get($this->reportUrl($key, $this->range()));
            $response->assertOk();
        }
    }

    public function test_superadmin_can_export_every_report_in_every_format(): void
    {
        foreach (ReportCatalog::keys() as $key) {
            foreach (['csv', 'xlsx', 'pdf'] as $format) {
                $response = $this->actingAs($this->superadmin)
                    ->get($this->exportUrl($key, $this->range(['format' => $format])));
                $response->assertOk();
            }
        }
    }
}
