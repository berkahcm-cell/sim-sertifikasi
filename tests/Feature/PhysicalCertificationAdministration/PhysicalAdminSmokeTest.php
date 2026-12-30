<?php

namespace Tests\Feature\PhysicalCertificationAdministration;

use App\Modules\PhysicalCertificationAdministration\Support\DocumentType;
use Tests\Feature\Reports\ReportsTestCase;

class PhysicalAdminSmokeTest extends ReportsTestCase
{
    public function test_superadmin_can_open_all_menu_pages(): void
    {
        $user = $this->superadmin;

        $urls = [
            route('admin.physical-admin.dashboard'),
            route('admin.physical-admin.activities.index'),
            route('admin.physical-admin.activities.show', $this->schedule1->id),
            route('admin.physical-admin.packages.index'),
            route('admin.physical-admin.checklists.index'),
            route('admin.physical-admin.templates.index'),
            route('admin.physical-admin.numbering.index'),
            route('admin.physical-admin.print-history.index'),
            route('admin.physical-admin.archive.index'),
            route('admin.physical-admin.certificates.index'),
            route('admin.physical-admin.documentation.index'),
        ];

        foreach (DocumentType::cases() as $type) {
            $urls[] = route('admin.physical-admin.documents.'.$type->menuSlug().'.index');
        }

        foreach ($urls as $url) {
            $response = $this->actingAs($user)->get($url);
            $response->assertOk();
        }
    }
}
