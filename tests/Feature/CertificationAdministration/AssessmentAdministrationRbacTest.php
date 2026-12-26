<?php

namespace Tests\Feature\CertificationAdministration;

use App\Enums\AssessorAssignmentRole;
use App\Enums\AssessorAssignmentStatus;
use App\Enums\UserRole;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Models\AssessmentAdminMinute;
use App\Modules\CertificationAdministration\Models\AssessmentAdminTemplate;
use App\Modules\CertificationAdministration\Support\DocumentType;
use App\Modules\CertificationAdministration\Support\TemplateType;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Support\Rbac\PermissionCatalog;
use App\Support\Rbac\RolePermissionMatrix;
use Illuminate\Support\Facades\Route;

class AssessmentAdministrationRbacTest extends AssessmentAdminTestCase
{
    public function test_permission_catalog_role_matrix_and_sidebar_group(): void
    {
        $permissions = PermissionCatalog::all();
        $this->assertSame(252, count($permissions));
        $this->assertSame(252, count(array_unique($permissions)));

        $adminPermissions = array_values(array_filter(
            $permissions,
            static fn (string $permission): bool => str_starts_with($permission, 'assessment-admin.'),
        ));
        $this->assertCount(23, $adminPermissions);

        $expectedCounts = [
            UserRole::Superadmin->value => 252,
            UserRole::AdminLsp->value => 221,
            UserRole::Direktur->value => 80,
            UserRole::AdminMitra->value => 59,
            UserRole::AdminTuk->value => 65,
            UserRole::Asesor->value => 71,
            UserRole::Asesi->value => 40,
        ];

        foreach ($expectedCounts as $role => $count) {
            $matrix = RolePermissionMatrix::forRole($role);
            $this->assertCount($count, $matrix, "Jumlah permission role {$role} tidak sesuai.");
            $this->assertSame($matrix, array_values(array_unique($matrix)));
            $this->assertSame([], array_values(array_diff($matrix, $permissions)), "Role {$role} memuat permission di luar katalog.");
        }

        $adminTukAdmin = array_values(array_filter(
            RolePermissionMatrix::forRole(UserRole::AdminTuk->value),
            static fn (string $p): bool => str_starts_with($p, 'assessment-admin.'),
        ));
        $this->assertCount(12, $adminTukAdmin);
        $this->assertContains('assessment-admin.minutes.create', $adminTukAdmin);
        $this->assertContains('assessment-admin.minutes.print', $adminTukAdmin);
        $this->assertNotContains('assessment-admin.minutes.review', $adminTukAdmin);
        $this->assertNotContains('assessment-admin.minutes.finalize', $adminTukAdmin);
        $this->assertNotContains('assessment-admin.templates.manage', $adminTukAdmin);

        $asesorAdmin = array_values(array_filter(
            RolePermissionMatrix::forRole(UserRole::Asesor->value),
            static fn (string $p): bool => str_starts_with($p, 'assessment-admin.'),
        ));
        $this->assertCount(16, $asesorAdmin);
        $this->assertContains('assessment-admin.assignment-letter.view', $asesorAdmin);
        $this->assertContains('assessment-admin.forms.print', $asesorAdmin);
        $this->assertNotContains('assessment-admin.minutes.create', $asesorAdmin);
        $this->assertNotContains('assessment-admin.decisions.view', $asesorAdmin);

        foreach ([UserRole::AdminLsp->value, UserRole::Superadmin->value] as $role) {
            $matrix = RolePermissionMatrix::forRole($role);
            foreach ($adminPermissions as $permission) {
                $this->assertContains($permission, $matrix, "Role {$role} tidak memiliki {$permission}.");
            }
        }
        foreach ([UserRole::Direktur->value, UserRole::AdminMitra->value, UserRole::Asesi->value] as $role) {
            $matrix = RolePermissionMatrix::forRole($role);
            foreach ($adminPermissions as $permission) {
                $this->assertNotContains($permission, $matrix, "Role {$role} tidak boleh memiliki {$permission}.");
            }
        }

        $adminNames = Route::getRoutes();
        $adminRoutes = [];
        foreach ($adminNames as $route) {
            $name = (string) $route->getName();
            if (str_starts_with($name, 'admin.assessment-admin.')) {
                $adminRoutes[] = $name;
            }
        }
        $this->assertCount(72, $adminRoutes);

        $this->actingAs($this->superadmin)
            ->get(route('admin.assessment-admin.dashboard'))
            ->assertOk()
            ->assertSee('Administrasi Sertifikasi')
            ->assertSee('Daftar Hadir Asesi')
            ->assertSee('Surat Tugas Asesor')
            ->assertSee('Template Dokumen')
            ->assertSee(route('admin.assessment-admin.documents.index'))
            ->assertSee(route('admin.assessment-admin.templates.index'));

        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.dashboard'))
            ->assertOk()
            ->assertSee('Administrasi Sertifikasi')
            ->assertSee('Daftar Hadir Asesi')
            ->assertSee('Berita Acara Asesmen')
            ->assertDontSee('href="'.route('admin.assessment-admin.assignment-letters.index').'"', false)
            ->assertDontSee('href="'.route('admin.assessment-admin.templates.index').'"', false)
            ->assertDontSee('href="'.route('admin.assessment-admin.decisions.index').'"', false);

        $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.dashboard'))
            ->assertOk()
            ->assertSee('Administrasi Sertifikasi')
            ->assertSee('Surat Tugas Asesor')
            ->assertSee('Formulir Pelaksanaan Asesmen')
            ->assertDontSee('href="'.route('admin.assessment-admin.minutes.index').'"', false)
            ->assertDontSee('href="'.route('admin.assessment-admin.decisions.index').'"', false)
            ->assertDontSee('href="'.route('admin.assessment-admin.templates.index').'"', false);

        $this->actingAs($this->asesiUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Administrasi Sertifikasi')
            ->assertDontSee(route('admin.assessment-admin.dashboard'));
    }

    public function test_role_access_matrix_across_all_routes(): void
    {
        $template = AssessmentAdminTemplate::query()->create([
            'code' => 'TMPL-MATRIX',
            'name' => 'Template Matriks',
            'document_type' => TemplateType::Minutes->value,
            'version' => 1,
            'is_active' => true,
            'paper_size' => 'A4',
            'orientation' => 'portrait',
            'created_by' => $this->adminLsp->id,
            'updated_by' => $this->adminLsp->id,
        ]);

        $minute = $this->make(AssessmentAdminMinute::class, [
            'assessment_schedule_id' => $this->schedule1->id,
            'version' => 1,
            'status' => 'draft',
            'is_current' => true,
            'title' => 'Draf Berita Acara Matriks',
            'meeting_date' => $this->date(1),
            'venue' => 'Ruang Uji',
            'tuk_name_snapshot' => 'TUK Alfa',
            'scheme_name_snapshot' => 'Skema Alfa',
            'scheme_version_snapshot' => '1.0',
            'created_by' => $this->adminLsp->id,
            'prepared_by' => $this->adminLsp->id,
        ]);

        $params = [
            'document' => fn () => AssessmentAdminDocument::query()->firstOrFail()->id,
            'schedule' => $this->schedule1->id,
            'assignment' => $this->sa1->id,
            'item' => $this->observationExecutionInstrument->id,
            'minute' => $minute->id,
            'result' => $this->result1->id,
            'decision' => $this->decision1->id,
            'template' => $template->id,
        ];

        // Pastikan dokumen registri tersedia untuk route dokumen.
        $this->actingAs($this->adminLsp)->get(route('admin.assessment-admin.preparation.show', $this->schedule1->id))->assertOk();
        $params['document'] = $params['document']();

        $getRoutes = [
            ['dashboard', []],
            ['documents.index', []],
            ['documents.show', ['document' => $params['document']]],
            ['documents.recap', []],
            ['print-history.index', []],
            ['attendance.applicant.index', []],
            ['attendance.applicant.show', ['schedule' => $params['schedule']]],
            ['attendance.applicant.print', ['schedule' => $params['schedule']]],
            ['attendance.applicant.pdf', ['schedule' => $params['schedule']]],
            ['attendance.applicant.docx', ['schedule' => $params['schedule']]],
            ['attendance.assessor.index', []],
            ['attendance.assessor.show', ['schedule' => $params['schedule']]],
            ['attendance.assessor.print', ['schedule' => $params['schedule']]],
            ['attendance.assessor.pdf', ['schedule' => $params['schedule']]],
            ['attendance.assessor.docx', ['schedule' => $params['schedule']]],
            ['assignment-letters.index', []],
            ['assignment-letters.show', ['assignment' => $params['assignment']]],
            ['assignment-letters.print', ['assignment' => $params['assignment']]],
            ['assignment-letters.pdf', ['assignment' => $params['assignment']]],
            ['assignment-letters.docx', ['assignment' => $params['assignment']]],
            ['preparation.index', []],
            ['preparation.show', ['schedule' => $params['schedule']]],
            ['preparation.print', ['schedule' => $params['schedule']]],
            ['preparation.pdf', ['schedule' => $params['schedule']]],
            ['preparation.docx', ['schedule' => $params['schedule']]],
            ['forms.index', []],
            ['forms.show', ['item' => $params['item']]],
            ['forms.print', ['item' => $params['item']]],
            ['forms.pdf', ['item' => $params['item']]],
            ['forms.docx', ['item' => $params['item']]],
            ['minutes.index', []],
            ['minutes.create', []],
            ['minutes.show', ['minute' => $params['minute']]],
            ['minutes.preview', ['minute' => $params['minute']]],
            ['minutes.print', ['minute' => $params['minute']]],
            ['minutes.pdf', ['minute' => $params['minute']]],
            ['minutes.docx', ['minute' => $params['minute']]],
            ['results.index', []],
            ['results.recap', []],
            ['results.recap-print', []],
            ['results.recap-pdf', []],
            ['results.recap-docx', []],
            ['results.show', ['result' => $params['result']]],
            ['results.print', ['result' => $params['result']]],
            ['results.pdf', ['result' => $params['result']]],
            ['results.docx', ['result' => $params['result']]],
            ['recommendations.index', []],
            ['recommendations.show', ['result' => $params['result']]],
            ['recommendations.print', ['result' => $params['result']]],
            ['recommendations.pdf', ['result' => $params['result']]],
            ['recommendations.docx', ['result' => $params['result']]],
            ['decisions.index', []],
            ['decisions.show', ['decision' => $params['decision']]],
            ['decisions.print', ['decision' => $params['decision']]],
            ['decisions.pdf', ['decision' => $params['decision']]],
            ['decisions.docx', ['decision' => $params['decision']]],
            ['templates.index', []],
            ['templates.create', []],
            ['templates.edit', ['template' => $params['template']]],
            ['templates.preview', ['template' => $params['template']]],
            ['numbering.edit', []],
        ];

        $postRoutes = [
            ['minutes.store', ['schedule_id' => $this->schedule1->id], 302],
            ['minutes.review', ['minute' => $params['minute']], 302],
            ['minutes.finalize', ['minute' => $params['minute']], 302],
            ['minutes.revise', ['minute' => $params['minute'], 'revision_reason' => 'Alasan revisi matriks'], 302],
            ['minutes.archive', ['minute' => $params['minute']], 302],
            ['templates.store', ['code' => 'TMPL-X', 'name' => 'X', 'document_type' => TemplateType::Minutes->value, 'orientation' => 'portrait'], 403],
            ['templates.logo', ['template' => $params['template']], 403],
            ['templates.activate', ['template' => $params['template']], 403],
            ['templates.deactivate', ['template' => $params['template']], 403],
        ];
        $putRoutes = [
            ['templates.update', ['template' => $params['template'], 'name' => 'Ubah', 'document_type' => TemplateType::Minutes->value, 'orientation' => 'portrait'], 403],
            ['numbering.update', ['document_type' => DocumentType::Minutes->value, 'period' => '2026', 'prefix' => 'BA', 'format' => '{prefix}/{org}/{year}/{sequence}', 'sequence' => 0, 'sequence_length' => 5, 'organization_code' => 'KOM'], 403],
        ];

        // Tamu diarahkan ke login, bukan 200/403.
        auth()->logout();
        foreach ($getRoutes as [$name, $query]) {
            $this->get(route('admin.assessment-admin.'.$name, $query))
                ->assertRedirect(route('login'));
        }

        // Peran non-pengguna administrasi ditolak 403 pada seluruh endpoint.
        foreach ([$this->direktur, $this->adminMitra, $this->asesiUser] as $user) {
            foreach ($getRoutes as [$name, $query]) {
                $this->actingAs($user)
                    ->get(route('admin.assessment-admin.'.$name, $query))
                    ->assertForbidden();
            }
            foreach ($postRoutes as [$name, $payload]) {
                $this->actingAs($user)
                    ->post(route('admin.assessment-admin.'.$name, array_intersect_key($payload, array_flip(['minute', 'template']))), $payload)
                    ->assertForbidden();
            }
            foreach ($putRoutes as [$name, $payload]) {
                $this->actingAs($user)
                    ->put(route('admin.assessment-admin.'.$name, array_intersect_key($payload, ['template' => true])), $payload)
                    ->assertForbidden();
            }
        }

        // Admin TUK: endpoint yang tidak diizinkan 403.
        $adminTukForbiddenGets = [
            'assignment-letters.index', 'assignment-letters.show', 'assignment-letters.print', 'assignment-letters.pdf', 'assignment-letters.docx',
            'forms.index', 'forms.show', 'forms.print', 'forms.pdf', 'forms.docx',
            'recommendations.index', 'recommendations.show', 'recommendations.print', 'recommendations.pdf', 'recommendations.docx',
            'decisions.index', 'decisions.show', 'decisions.print', 'decisions.pdf', 'decisions.docx',
            'templates.index', 'templates.create', 'templates.edit', 'templates.preview', 'numbering.edit',
        ];
        foreach ($getRoutes as [$name, $query]) {
            if (in_array($name, $adminTukForbiddenGets, true)) {
                $this->actingAs($this->adminTuk)
                    ->get(route('admin.assessment-admin.'.$name, $query))
                    ->assertForbidden();
            }
        }
        foreach (['minutes.review', 'minutes.finalize', 'minutes.revise', 'minutes.archive'] as $name) {
            $this->actingAs($this->adminTuk)
                ->post(route('admin.assessment-admin.'.$name, ['minute' => $params['minute']]), ['revision_reason' => 'Tidak boleh'])
                ->assertForbidden();
        }
        foreach (['templates.store', 'templates.logo', 'templates.activate', 'templates.deactivate'] as $name) {
            $payload = $name === 'templates.store'
                ? ['code' => 'TMPL-X', 'name' => 'X', 'document_type' => TemplateType::Minutes->value, 'orientation' => 'portrait']
                : [];
            $routeParams = $name === 'templates.store' ? [] : ['template' => $params['template']];
            $this->actingAs($this->adminTuk)
                ->post(route('admin.assessment-admin.'.$name, $routeParams), $payload)
                ->assertForbidden();
        }
        $this->actingAs($this->adminTuk)
            ->put(route('admin.assessment-admin.templates.update', ['template' => $params['template']]), ['name' => 'X', 'document_type' => TemplateType::Minutes->value, 'orientation' => 'portrait'])
            ->assertForbidden();
        $this->actingAs($this->adminTuk)
            ->put(route('admin.assessment-admin.numbering.update'), ['document_type' => DocumentType::Minutes->value, 'period' => '2026', 'prefix' => 'BA', 'format' => '{prefix}/{org}/{year}/{sequence}', 'sequence' => 0, 'sequence_length' => 5, 'organization_code' => 'KOM'])
            ->assertForbidden();

        // Admin TUK dapat mengakses endpoint dalam scope-nya.
        foreach ([
            'dashboard', 'documents.index', 'documents.show', 'documents.recap', 'print-history.index',
            'attendance.applicant.index', 'attendance.applicant.show', 'attendance.applicant.print', 'attendance.applicant.docx',
            'attendance.assessor.index', 'attendance.assessor.show', 'attendance.assessor.print', 'attendance.assessor.docx',
            'preparation.index', 'preparation.show', 'preparation.print', 'preparation.docx',
            'minutes.index', 'minutes.create', 'minutes.show', 'minutes.preview', 'minutes.print', 'minutes.docx',
            'results.index', 'results.recap', 'results.recap-print', 'results.recap-docx', 'results.show', 'results.print', 'results.docx',
        ] as $name) {
            $query = collect($getRoutes)->firstWhere(0, $name)[1] ?? [];
            $response = $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.'.$name, $query));
            $this->assertContains($response->getStatusCode(), [200, 302], "Admin TUK seharusnya dapat mengakses {$name}.");
            $this->assertNotSame(403, $response->getStatusCode());
            $this->assertNotSame(401, $response->getStatusCode());
        }
        $this->actingAs($this->adminTuk)
            ->post(route('admin.assessment-admin.minutes.store'), ['schedule_id' => $this->schedule1->id, 'summary' => 'Ringkasan matriks'])
            ->assertRedirect();

        // Asesor: endpoint terlarang 403.
        $asesorForbiddenGets = [
            'minutes.index', 'minutes.create', 'minutes.show', 'minutes.preview', 'minutes.print', 'minutes.pdf', 'minutes.docx',
            'decisions.index', 'decisions.show', 'decisions.print', 'decisions.pdf', 'decisions.docx',
            'templates.index', 'templates.create', 'templates.edit', 'templates.preview', 'numbering.edit',
        ];
        foreach ($getRoutes as [$name, $query]) {
            if (in_array($name, $asesorForbiddenGets, true)) {
                $this->actingAs($this->asesor1User)
                    ->get(route('admin.assessment-admin.'.$name, $query))
                    ->assertForbidden();
            }
        }
        foreach (['minutes.store', 'minutes.review', 'minutes.finalize', 'minutes.revise', 'minutes.archive'] as $name) {
            $routeParams = $name === 'minutes.store' ? [] : ['minute' => $params['minute']];
            $this->actingAs($this->asesor1User)
                ->post(route('admin.assessment-admin.'.$name, $routeParams), ['schedule_id' => $this->schedule1->id])
                ->assertForbidden();
        }
        foreach (['templates.store', 'templates.logo', 'templates.activate', 'templates.deactivate'] as $name) {
            $routeParams = $name === 'templates.store' ? [] : ['template' => $params['template']];
            $this->actingAs($this->asesor1User)
                ->post(route('admin.assessment-admin.'.$name, $routeParams), [])
                ->assertForbidden();
        }
        $this->actingAs($this->asesor1User)
            ->put(route('admin.assessment-admin.templates.update', ['template' => $params['template']]), [])
            ->assertForbidden();
        $this->actingAs($this->asesor1User)
            ->put(route('admin.assessment-admin.numbering.update'), [])
            ->assertForbidden();

        // Asesor dapat mengakses endpoint dalam penugasan validnya.
        foreach ([
            'dashboard', 'documents.index', 'documents.show', 'documents.recap', 'print-history.index',
            'attendance.applicant.index', 'attendance.applicant.show', 'attendance.applicant.print', 'attendance.applicant.docx',
            'attendance.assessor.index', 'attendance.assessor.show', 'attendance.assessor.print', 'attendance.assessor.docx',
            'assignment-letters.index', 'assignment-letters.show', 'assignment-letters.print', 'assignment-letters.docx',
            'preparation.index', 'preparation.show', 'preparation.print', 'preparation.docx',
            'forms.index', 'forms.show', 'forms.print', 'forms.docx',
            'results.index', 'results.recap', 'results.recap-print', 'results.recap-docx', 'results.show', 'results.print', 'results.docx',
            'recommendations.index', 'recommendations.show', 'recommendations.print', 'recommendations.docx',
        ] as $name) {
            $query = collect($getRoutes)->firstWhere(0, $name)[1] ?? [];
            $response = $this->actingAs($this->asesor1User)->get(route('admin.assessment-admin.'.$name, $query));
            $this->assertContains($response->getStatusCode(), [200, 302], "Asesor seharusnya dapat mengakses {$name}.");
            $this->assertNotSame(403, $response->getStatusCode());
        }

        // Admin LSP dan Superadmin tidak pernah mendapat 401/403 pada endpoint GET.
        foreach ([$this->adminLsp, $this->superadmin] as $user) {
            foreach ($getRoutes as [$name, $query]) {
                $response = $this->actingAs($user)->get(route('admin.assessment-admin.'.$name, $query));
                $this->assertNotContains($response->getStatusCode(), [401, 403], "{$name} tidak boleh ditolak untuk peran LSP.");
            }
        }
    }

    public function test_cross_tenant_scope_and_idor_protection(): void
    {
        // Admin TUK hanya TUK sendiri.
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.attendance.applicant.show', $this->schedule1->id))->assertOk();
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.attendance.applicant.show', $this->schedule2->id))->assertNotFound();
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.attendance.assessor.show', $this->schedule2->id))->assertNotFound();
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.preparation.show', $this->schedule1->id))->assertOk();
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.preparation.show', $this->schedule2->id))->assertNotFound();
        // Admin TUK tidak memiliki izin formulir, rekomendasi, dan keputusan.
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.forms.show', $this->observationExecutionInstrument->id))->assertForbidden();
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.forms.show', $this->otherInterviewExecutionInstrument->id))->assertForbidden();
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.recommendations.show', $this->result1->id))->assertForbidden();
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.recommendations.show', $this->result2->id))->assertForbidden();
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.decisions.show', $this->decision1->id))->assertForbidden();
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.decisions.show', $this->decision2->id))->assertForbidden();
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.results.show', $this->result1->id))->assertOk();
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.results.show', $this->result2->id))->assertNotFound();

        // Dokumen registri: dokumen jadwal 1 milik TUK 1 terlihat, dokumen jadwal 2 tidak.
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.preparation.show', $this->schedule1->id))->assertOk();
        $ownDocument = AssessmentAdminDocument::query()
            ->where('registry_key', 'preparation:schedule:'.$this->schedule1->id)->firstOrFail();
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.documents.show', $ownDocument->id))->assertOk();

        $this->actingAs($this->adminLsp)->get(route('admin.assessment-admin.preparation.show', $this->schedule2->id))->assertOk();
        $otherDocument = AssessmentAdminDocument::query()
            ->where('registry_key', 'preparation:schedule:'.$this->schedule2->id)->firstOrFail();
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.documents.show', $otherDocument->id))->assertNotFound();

        // Asesor 1 hanya jadwal dengan penugasan valid (SASG-001).
        $this->actingAs($this->asesor1User)->get(route('admin.assessment-admin.attendance.applicant.show', $this->schedule1->id))->assertOk();
        $this->actingAs($this->asesor1User)->get(route('admin.assessment-admin.attendance.applicant.show', $this->schedule2->id))->assertNotFound();
        $this->actingAs($this->asesor1User)->get(route('admin.assessment-admin.assignment-letters.show', $this->sa1->id))->assertOk();
        $this->actingAs($this->asesor1User)->get(route('admin.assessment-admin.assignment-letters.show', $this->sa2->id))->assertNotFound();
        $this->actingAs($this->asesor1User)->get(route('admin.assessment-admin.preparation.show', $this->schedule1->id))->assertOk();
        $this->actingAs($this->asesor1User)->get(route('admin.assessment-admin.preparation.show', $this->schedule2->id))->assertNotFound();
        $this->actingAs($this->asesor1User)->get(route('admin.assessment-admin.forms.show', $this->observationExecutionInstrument->id))->assertOk();
        $this->actingAs($this->asesor1User)->get(route('admin.assessment-admin.forms.show', $this->otherInterviewExecutionInstrument->id))->assertNotFound();
        $this->actingAs($this->asesor1User)->get(route('admin.assessment-admin.results.show', $this->result1->id))->assertOk();
        $this->actingAs($this->asesor1User)->get(route('admin.assessment-admin.results.show', $this->result2->id))->assertNotFound();
        $this->actingAs($this->asesor1User)->get(route('admin.assessment-admin.recommendations.show', $this->result1->id))->assertOk();
        $this->actingAs($this->asesor1User)->get(route('admin.assessment-admin.recommendations.show', $this->result2->id))->assertNotFound();

        // Penugasan Cancelled tidak membuka scope.
        $cancelledForAssessor2OnSchedule1 = $this->make(ScheduleAssessor::class, [
            'assignment_number' => 'SASG-CANCEL',
            'assessment_schedule_id' => $this->schedule1->id,
            'assessor_id' => $this->assessor2->id,
            'role' => AssessorAssignmentRole::MemberAssessor,
            'status' => AssessorAssignmentStatus::Cancelled,
            'cancelled_at' => $this->ts(1),
            'cancellation_reason' => 'Dibatalkan untuk pengujian.',
            'created_at' => $this->ts(2),
            'updated_at' => $this->ts(1),
        ]);
        $this->actingAs($this->asesor2User)->get(route('admin.assessment-admin.assignment-letters.show', $cancelledForAssessor2OnSchedule1->id))->assertNotFound();
        $this->actingAs($this->asesor2User)->get(route('admin.assessment-admin.attendance.applicant.show', $this->schedule1->id))->assertNotFound();

        // Asesor 2 tetap dapat melihat hasil & rekomendasi miliknya meski penugasan dibatalkan.
        $this->actingAs($this->asesor2User)->get(route('admin.assessment-admin.results.show', $this->result2->id))->assertOk();
        $this->actingAs($this->asesor2User)->get(route('admin.assessment-admin.recommendations.show', $this->result2->id))->assertOk();
        $this->actingAs($this->asesor2User)->get(route('admin.assessment-admin.attendance.applicant.show', $this->schedule2->id))->assertNotFound();
        $this->actingAs($this->asesor2User)->get(route('admin.assessment-admin.assignment-letters.show', $this->sa2->id))->assertNotFound();
        $this->actingAs($this->asesor2User)->get(route('admin.assessment-admin.forms.show', $this->otherInterviewExecutionInstrument->id))->assertNotFound();
        $this->actingAs($this->asesor2User)->get(route('admin.assessment-admin.preparation.show', $this->schedule2->id))->assertNotFound();

        // Setelah penugasan valid, scope Asesor 2 terbuka.
        $this->sa2->forceFill(['status' => AssessorAssignmentStatus::Confirmed])->save();
        $this->actingAs($this->asesor2User)->get(route('admin.assessment-admin.attendance.applicant.show', $this->schedule2->id))->assertOk();
        $this->actingAs($this->asesor2User)->get(route('admin.assessment-admin.assignment-letters.show', $this->sa2->id))->assertOk();
        $this->actingAs($this->asesor2User)->get(route('admin.assessment-admin.forms.show', $this->otherInterviewExecutionInstrument->id))->assertOk();
        $this->actingAs($this->asesor2User)->get(route('admin.assessment-admin.preparation.show', $this->schedule2->id))->assertOk();

        // Admin LSP melihat kedua scope.
        foreach ([$this->schedule1->id, $this->schedule2->id] as $scheduleId) {
            $this->actingAs($this->adminLsp)->get(route('admin.assessment-admin.preparation.show', $scheduleId))->assertOk();
            $this->actingAs($this->adminLsp)->get(route('admin.assessment-admin.attendance.applicant.show', $scheduleId))->assertOk();
        }
        $this->actingAs($this->adminLsp)->get(route('admin.assessment-admin.results.show', $this->result2->id))->assertOk();
        $this->actingAs($this->adminLsp)->get(route('admin.assessment-admin.decisions.show', $this->decision2->id))->assertOk();

        // POST berita acara lintas scope ditolak 404; dalam scope berhasil.
        $this->actingAs($this->adminTuk)
            ->post(route('admin.assessment-admin.minutes.store'), ['schedule_id' => $this->schedule2->id, 'summary' => 'Lintas TUK'])
            ->assertNotFound();
        $this->actingAs($this->adminTuk)
            ->post(route('admin.assessment-admin.minutes.store'), ['schedule_id' => $this->schedule1->id, 'summary' => 'Dalam TUK'])
            ->assertRedirect();

        $minuteOwn = AssessmentAdminMinute::query()->where('assessment_schedule_id', $this->schedule1->id)->firstOrFail();
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.minutes.show', $minuteOwn->id))->assertOk();
        $this->actingAs($this->asesor1User)->get(route('admin.assessment-admin.minutes.show', $minuteOwn->id))->assertForbidden();

        $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.minutes.store'), ['schedule_id' => $this->schedule2->id, 'summary' => 'Scope LSP'])
            ->assertRedirect();
        $minuteOther = AssessmentAdminMinute::query()->where('assessment_schedule_id', $this->schedule2->id)->firstOrFail();
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.minutes.show', $minuteOther->id))->assertNotFound();
        $this->actingAs($this->asesor1User)->get(route('admin.assessment-admin.minutes.show', $minuteOther->id))->assertForbidden();

        // Riwayat cetak mengikuti scope TUK.
        $this->actingAs($this->adminLsp)->get(route('admin.assessment-admin.preparation.print', $this->schedule2->id))->assertOk();
        $response = $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.print-history.index', $this->range()));
        $response->assertOk();
        $response->assertDontSee('JAD-002');
        $this->actingAs($this->adminLsp)->get(route('admin.assessment-admin.preparation.print', $this->schedule1->id))->assertOk();
        $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.print-history.index', $this->range()))
            ->assertOk()
            ->assertSee('JAD-001')
            ->assertDontSee('JAD-002');
    }

    public function test_filter_validation_and_out_of_scope_filters(): void
    {
        // Validasi web -> redirect dengan error session.
        $this->actingAs($this->superadmin)
            ->from(route('admin.assessment-admin.dashboard'))
            ->get(route('admin.assessment-admin.dashboard', ['date_from' => 'bukan-tanggal']))
            ->assertRedirect(route('admin.assessment-admin.dashboard'))
            ->assertSessionHasErrors('date_from');

        $this->actingAs($this->superadmin)
            ->from(route('admin.assessment-admin.dashboard'))
            ->get(route('admin.assessment-admin.dashboard', ['status' => 'status-invalid']))
            ->assertRedirect(route('admin.assessment-admin.dashboard'))
            ->assertSessionHasErrors('status');

        $this->actingAs($this->superadmin)
            ->from(route('admin.assessment-admin.dashboard'))
            ->get(route('admin.assessment-admin.dashboard', ['date_from' => $this->date(1), 'date_to' => $this->date(5)]))
            ->assertRedirect(route('admin.assessment-admin.dashboard'))
            ->assertSessionHasErrors('date_to');

        $this->actingAs($this->superadmin)
            ->from(route('admin.assessment-admin.documents.index'))
            ->get(route('admin.assessment-admin.documents.index', ['tuk_id' => 0]))
            ->assertRedirect(route('admin.assessment-admin.documents.index'))
            ->assertSessionHasErrors('tuk_id');

        // Validasi JSON -> 422.
        foreach ([
            ['date_from' => 'salah', 'date_from_expected' => 'date_from'],
            ['date_to' => '2026-99-99'],
            ['scheme_id' => 0],
            ['mitra_id' => 'abc'],
            ['tuk_id' => -1],
            ['assessor_id' => 0],
            ['status' => 'unknown-status'],
            ['date_from' => $this->date(1), 'date_to' => $this->date(5), 'date_from_expected' => 'date_to'],
        ] as $query) {
            $expectedKey = $query['date_from_expected'] ?? array_key_first($query);
            unset($query['date_from_expected']);
            $this->actingAs($this->superadmin)
                ->getJson(route('admin.assessment-admin.dashboard', $query))
                ->assertStatus(422)
                ->assertJsonValidationErrors($expectedKey);
        }

        // Admin TUK: filter skema ditolak seluruhnya; mitra/tuk/asesor di luar scope ditolak.
        foreach ([
            ['scheme_id' => $this->scheme1->id],
            ['mitra_id' => $this->mitra2->id],
            ['tuk_id' => $this->tuk2->id],
            ['assessor_id' => $this->assessor2->id],
        ] as $query) {
            $this->actingAs($this->adminTuk)
                ->getJson(route('admin.assessment-admin.dashboard', $query))
                ->assertStatus(422)
                ->assertJsonValidationErrors(array_keys($query));
        }
        $this->actingAs($this->adminTuk)
            ->getJson(route('admin.assessment-admin.dashboard', [
                ...$this->rangeQuery,
                'mitra_id' => $this->mitra1->id,
                'tuk_id' => $this->tuk1->id,
                'assessor_id' => $this->assessor1->id,
            ]))
            ->assertOk();

        // Asesor: filter mitra ditolak; skema/tuk/asesor di luar scope ditolak.
        foreach ([
            ['mitra_id' => $this->mitra1->id],
            ['scheme_id' => $this->scheme2->id],
            ['tuk_id' => $this->tuk2->id],
            ['assessor_id' => $this->assessor2->id],
        ] as $query) {
            $this->actingAs($this->asesor1User)
                ->getJson(route('admin.assessment-admin.dashboard', $query))
                ->assertStatus(422)
                ->assertJsonValidationErrors(array_keys($query));
        }
        $this->actingAs($this->asesor1User)
            ->getJson(route('admin.assessment-admin.dashboard', [
                ...$this->rangeQuery,
                'scheme_id' => $this->scheme1->id,
                'tuk_id' => $this->tuk1->id,
                'assessor_id' => $this->assessor1->id,
            ]))
            ->assertOk();

        // Endpoint dengan filter tambahan juga memvalidasi.
        $this->actingAs($this->adminTuk)
            ->getJson(route('admin.assessment-admin.documents.index', ['schedule_id' => $this->schedule2->id]))
            ->assertNotFound();
        $this->actingAs($this->adminTuk)
            ->getJson(route('admin.assessment-admin.documents.index', ['document_type' => 'tidak-dikenal']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('document_type');
        $this->actingAs($this->superadmin)
            ->getJson(route('admin.assessment-admin.templates.index', ['type' => 'tidak-dikenal', 'active' => '2']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['type', 'active']);
    }
}
