<?php

namespace Tests\Feature\Competency;

use App\Enums\CompetencyUnitStatus;
use App\Enums\SchemeStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentItem;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Services\CompetencyImportService;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorScheme;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CompetencyUnitManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_guest_and_unauthorized_roles_cannot_access_unit_management(): void
    {
        $this->get(route('competency-units.index'))->assertRedirect(route('login'));

        $plain = User::factory()->create();
        $this->actingAs($plain)->get(route('competency-units.index'))->assertForbidden();

        $unit = CompetencyUnit::factory()->create();

        foreach ([UserRole::AdminMitra, UserRole::AdminTuk] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get(route('competency-units.index'))->assertForbidden();
            $this->actingAs($user)->get(route('competency-units.show', $unit))->assertForbidden();
        }

        $asesi = $this->userWithRole(UserRole::Asesi);
        $this->actingAs($asesi)->get(route('competency-units.create'))->assertForbidden();
        $this->actingAs($asesi)->post(route('competency-units.store'), $this->unitPayload())->assertForbidden();
    }

    public function test_admin_lsp_can_create_and_update_unit_with_audit_and_status_sync(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $scheme = Scheme::factory()->create();

        $this->actingAs($admin)
            ->post(route('competency-units.store'), $this->unitPayload([
                'scheme_id' => $scheme->id,
                'code' => 'j.620100.005.02',
                'title' => 'Menerapkan Keselamatan Kerja',
                'standard_reference' => 'SKKNI Konstruksi',
                'standard_version' => '2018',
                'status' => CompetencyUnitStatus::Active->value,
            ]))
            ->assertSessionHasNoErrors();

        $unit = CompetencyUnit::query()->firstOrFail();
        $this->assertSame('J.620100.005.02', $unit->code);
        $this->assertSame($scheme->id, $unit->scheme_id);
        $this->assertSame(CompetencyUnitStatus::Active, $unit->status);
        $this->assertTrue($unit->is_active);
        $this->assertSame($admin->id, $unit->created_by);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'competency_unit.created',
            'entity_id' => $unit->id,
            'entity_type' => $unit->getMorphClass(),
        ]);

        $this->actingAs($admin)
            ->put(route('competency-units.update', $unit), $this->unitPayload([
                'scheme_id' => $scheme->id,
                'code' => $unit->code,
                'title' => 'Judul Unit Diperbarui',
                'status' => CompetencyUnitStatus::Inactive->value,
            ]))
            ->assertRedirect(route('competency-units.show', $unit));

        $unit->refresh();
        $this->assertSame('Judul Unit Diperbarui', $unit->title);
        $this->assertSame(CompetencyUnitStatus::Inactive, $unit->status);
        $this->assertFalse($unit->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'competency_unit.updated', 'entity_id' => $unit->id]);
    }

    public function test_unit_required_fields_code_uniqueness_and_status_are_validated(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $scheme = Scheme::factory()->create();
        CompetencyUnit::factory()->create(['code' => 'UNIT-DUP-001']);

        $this->actingAs($admin)
            ->post(route('competency-units.store'), $this->unitPayload([
                'scheme_id' => '',
                'code' => '',
                'title' => '',
            ]))
            ->assertSessionHasErrors(['scheme_id', 'code', 'title']);

        $this->actingAs($admin)
            ->post(route('competency-units.store'), $this->unitPayload([
                'scheme_id' => $scheme->id,
                'code' => 'UNIT-DUP-001',
            ]))
            ->assertSessionHasErrors('code');

        $this->actingAs($admin)
            ->post(route('competency-units.store'), $this->unitPayload([
                'scheme_id' => $scheme->id,
                'code' => 'UNIT-BAD-001',
                'status' => 'tidak-valid',
            ]))
            ->assertSessionHasErrors('status');

        $this->assertSame(1, CompetencyUnit::withTrashed()->count());
    }

    public function test_scheme_unit_relation_and_hierarchy_crud_are_audited(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $scheme = Scheme::factory()->create(['name' => 'Skema Hierarki Uji']);

        $this->actingAs($admin)->post(route('competency-units.store'), $this->unitPayload([
            'scheme_id' => $scheme->id,
            'code' => 'UNIT-HIER-001',
            'title' => 'Unit Hierarki',
        ]))->assertSessionHasNoErrors();

        $unit = CompetencyUnit::query()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('competency-units.elements.store', $unit), [
                'code' => '1',
                'title' => 'Elemen Pertama',
                'description' => 'Deskripsi elemen.',
            ])
            ->assertRedirect(route('competency-units.show', $unit));

        $element = $unit->elements()->firstOrFail();
        $this->assertSame(1, $element->sort_order);

        $this->actingAs($admin)
            ->post(route('competency-units.elements.criteria.store', [$unit, $element]), [
                'code' => '1.1',
                'description' => 'KUK pertama.',
            ])
            ->assertRedirect(route('competency-units.show', $unit));

        $criterion = $element->performanceCriteria()->firstOrFail();
        $this->assertSame(1, $criterion->sort_order);

        $this->actingAs($admin)
            ->put(route('competency-units.elements.criteria.update', [$unit, $element, $criterion]), [
                'code' => '1.2',
                'description' => 'KUK diperbarui.',
                'sort_order' => 2,
            ])
            ->assertRedirect(route('competency-units.show', $unit));

        $criterion->refresh();
        $this->assertSame('1.2', $criterion->code);
        $this->assertSame(2, $criterion->sort_order);

        $this->assertDatabaseHas('audit_logs', ['action' => 'competency_element.created', 'entity_id' => $element->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'performance_criterion.created', 'entity_id' => $criterion->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'performance_criterion.updated', 'entity_id' => $criterion->id]);

        // Skema menampilkan jumlah unit dan daftar unit.
        $this->actingAs($admin)->get(route('schemes.show', $scheme))
            ->assertOk()
            ->assertSee('Unit Hierarki');
    }

    public function test_nested_element_and_criterion_access_prevents_idor(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $unit = CompetencyUnit::factory()->create();
        $otherUnit = CompetencyUnit::factory()->create();
        $element = CompetencyElement::factory()->create(['competency_unit_id' => $unit->id]);
        $otherElement = CompetencyElement::factory()->create(['competency_unit_id' => $otherUnit->id]);
        $criterion = PerformanceCriterion::factory()->create(['competency_element_id' => $element->id]);
        $otherCriterion = PerformanceCriterion::factory()->create(['competency_element_id' => $otherElement->id]);

        // Elemen milik unit lain tidak boleh diubah lewat unit ini.
        $this->actingAs($admin)
            ->put(route('competency-units.elements.update', [$unit, $otherElement]), [
                'title' => 'Percobaan IDOR',
            ])
            ->assertNotFound();

        // KUK milik elemen lain tidak boleh dihapus lewat elemen ini.
        $this->actingAs($admin)
            ->delete(route('competency-units.elements.criteria.destroy', [$unit, $element, $otherCriterion]))
            ->assertNotFound();

        // KUK yang valid tetap dapat diubah.
        $this->actingAs($admin)
            ->put(route('competency-units.elements.criteria.update', [$unit, $element, $criterion]), [
                'description' => 'Perubahan sah.',
            ])
            ->assertRedirect(route('competency-units.show', $unit));
    }

    public function test_used_unit_blocks_identity_change_and_archiving_but_allows_descriptive_update(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $superadmin = $this->userWithRole(UserRole::Superadmin);
        $scheme = Scheme::factory()->create();
        $otherScheme = Scheme::factory()->create();

        $unit = CompetencyUnit::factory()->create(['scheme_id' => $scheme->id, 'code' => 'UNIT-USED-001']);
        $element = CompetencyElement::factory()->create(['competency_unit_id' => $unit->id]);
        $criterion = PerformanceCriterion::factory()->create(['competency_element_id' => $element->id]);
        $assessment = Assessment::factory()->create();

        AssessmentItem::create([
            'assessment_id' => $assessment->id,
            'competency_unit_id' => $unit->id,
            'competency_element_id' => $element->id,
            'performance_criteria_id' => $criterion->id,
        ]);

        $this->assertTrue($unit->hasOperationalHistory());
        $this->assertFalse($superadmin->can('delete', $unit));

        $this->actingAs($admin)
            ->put(route('competency-units.update', $unit), $this->unitPayload([
                'scheme_id' => $otherScheme->id,
                'code' => 'UNIT-BARU-001',
                'title' => $unit->title,
            ]))
            ->assertSessionHasErrors('scheme_id');

        $unit->refresh();
        $this->assertSame($scheme->id, $unit->scheme_id);
        $this->assertSame('UNIT-USED-001', $unit->code);

        $this->actingAs($admin)
            ->put(route('competency-units.update', $unit), $this->unitPayload([
                'scheme_id' => $scheme->id,
                'code' => $unit->code,
                'title' => 'Judul Boleh Berubah',
                'description' => 'Deskripsi baru.',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('Judul Boleh Berubah', $unit->fresh()->title);

        $this->actingAs($superadmin)
            ->delete(route('competency-units.destroy', $unit))
            ->assertForbidden();

        $this->assertDatabaseHas('competency_units', ['id' => $unit->id, 'deleted_at' => null]);
    }

    public function test_clean_unit_archive_soft_deletes_hierarchy_and_is_audited(): void
    {
        $superadmin = $this->userWithRole(UserRole::Superadmin);
        $unit = CompetencyUnit::factory()->create();
        $element = CompetencyElement::factory()->create(['competency_unit_id' => $unit->id]);
        $criterion = PerformanceCriterion::factory()->create(['competency_element_id' => $element->id]);

        $this->actingAs($superadmin)
            ->delete(route('competency-units.destroy', $unit))
            ->assertRedirect(route('competency-units.index'));

        $this->assertSoftDeleted('competency_units', ['id' => $unit->id]);
        $this->assertSoftDeleted('competency_elements', ['id' => $element->id]);
        $this->assertSoftDeleted('performance_criteria', ['id' => $criterion->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'competency_unit.archived', 'entity_id' => $unit->id]);
    }

    public function test_import_preview_and_commit_create_hierarchy(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $scheme = Scheme::factory()->create(['code' => 'SKM-IMPOR-001']);

        $content = $this->csvContent([
            ['SKM-IMPOR-001', 'UNIT-IMPOR-001', 'Unit Import', 'Deskripsi', 'SKKNI', '2018', 'aktif', '1', 'Elemen Satu', 'Desc', '1.1', 'KUK satu.'],
            ['SKM-IMPOR-001', 'UNIT-IMPOR-001', 'Unit Import', 'Deskripsi', 'SKKNI', '2018', 'aktif', '1', 'Elemen Satu', 'Desc', '1.2', 'KUK dua.'],
            ['SKM-IMPOR-001', 'UNIT-IMPOR-001', 'Unit Import', 'Deskripsi', 'SKKNI', '2018', 'aktif', '2', 'Elemen Dua', 'Desc', '2.1', 'KUK tiga.'],
        ]);

        $this->actingAs($admin)
            ->post(route('competency-units.import.preview'), [
                'file' => UploadedFile::fake()->createWithContent('import.csv', $content),
            ])
            ->assertOk()
            ->assertSee('Unit Import')
            ->assertSee('Seluruh baris valid');

        $this->actingAs($admin)
            ->post(route('competency-units.import.confirm'))
            ->assertRedirect(route('competency-units.index'));

        $unit = CompetencyUnit::query()->where('code', 'UNIT-IMPOR-001')->firstOrFail();
        $this->assertSame($scheme->id, $unit->scheme_id);
        $this->assertCount(2, $unit->elements);
        $this->assertSame(3, PerformanceCriterion::query()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'competency.imported']);
    }

    public function test_import_rejects_invalid_rows_duplicates_and_existing_codes(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        Scheme::factory()->create(['code' => 'SKM-IMPOR-002']);
        CompetencyUnit::factory()->create(['code' => 'UNIT-EXISTS-001']);

        $invalid = $this->csvContent([
            ['SKM-TIDAK-ADA', 'UNIT-BAD-001', '', 'Deskripsi', '', '', 'salah', '', 'Elemen', '', '', ''],
        ]);

        $this->actingAs($admin)
            ->post(route('competency-units.import.preview'), [
                'file' => UploadedFile::fake()->createWithContent('invalid.csv', $invalid),
            ])
            ->assertOk()
            ->assertSee('tidak ditemukan')
            ->assertSee('Baris Bermasalah');

        // Konfirmasi tidak boleh menyimpan data yang tidak valid.
        $this->actingAs($admin)
            ->post(route('competency-units.import.confirm'))
            ->assertSessionHasErrors('import');

        $this->assertSame(1, CompetencyUnit::withTrashed()->count());

        $existing = $this->csvContent([
            ['SKM-IMPOR-002', 'UNIT-EXISTS-001', 'Unit Duplikat', 'Deskripsi', '', '', 'aktif', '1', 'Elemen', '', '1.1', 'KUK.'],
        ]);

        $this->actingAs($admin)
            ->post(route('competency-units.import.preview'), [
                'file' => UploadedFile::fake()->createWithContent('duplicate.csv', $existing),
            ])
            ->assertOk()
            ->assertSee('sudah digunakan pada database');

        // Kode KUK duplikat dalam elemen yang sama juga ditolak.
        $duplicateCriteria = $this->csvContent([
            ['SKM-IMPOR-002', 'UNIT-NEW-001', 'Unit Baru', 'Deskripsi', '', '', 'aktif', '1', 'Elemen', '', '1.1', 'KUK satu.'],
            ['SKM-IMPOR-002', 'UNIT-NEW-001', 'Unit Baru', 'Deskripsi', '', '', 'aktif', '1', 'Elemen', '', '1.1', 'KUK dua.'],
        ]);

        $this->actingAs($admin)
            ->post(route('competency-units.import.preview'), [
                'file' => UploadedFile::fake()->createWithContent('criteria.csv', $duplicateCriteria),
            ])
            ->assertOk()
            ->assertSee('duplikat pada elemen yang sama');

        // Kode unit yang sama tidak boleh dipakai lintas skema dalam satu berkas.
        Scheme::factory()->create(['code' => 'SKM-IMPOR-003']);
        $crossScheme = $this->csvContent([
            ['SKM-IMPOR-002', 'UNIT-CROSS-001', 'Unit Lintas', 'Deskripsi', '', '', 'aktif', '1', 'Elemen', '', '1.1', 'KUK satu.'],
            ['SKM-IMPOR-003', 'UNIT-CROSS-001', 'Unit Lintas', 'Deskripsi', '', '', 'aktif', '1', 'Elemen', '', '1.2', 'KUK dua.'],
        ]);

        $this->actingAs($admin)
            ->post(route('competency-units.import.preview'), [
                'file' => UploadedFile::fake()->createWithContent('cross-scheme.csv', $crossScheme),
            ])
            ->assertOk()
            ->assertSee('lebih dari satu skema');
    }

    public function test_import_can_create_new_scheme_units_and_elements_without_criteria(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $content = $this->csvContent([
            [
                'SKM-IMPOR-BARU', 'UNIT-BARU-001', 'Unit Baru', 'Deskripsi unit', 'SKKNI', '2024', 'aktif',
                '1', 'Elemen Satu', 'Deskripsi elemen satu', '', '',
                'Skema Baru Import', 'okupasi', '1.2', 'Deskripsi skema baru', 'Syarat skema baru',
                'DOK-IMP-001', '2026-01-01', '2027-01-01',
            ],
            [
                'SKM-IMPOR-BARU', 'UNIT-BARU-001', 'Unit Baru', 'Deskripsi unit', 'SKKNI', '2024', 'aktif',
                '2', 'Elemen Dua', 'Deskripsi elemen dua', '', '',
                '', '', '', '', '', '', '', '',
            ],
        ]);

        $this->actingAs($admin)
            ->post(route('competency-units.import.preview'), [
                'file' => UploadedFile::fake()->createWithContent('skema-baru.csv', $content),
            ])
            ->assertOk()
            ->assertSee('Skema Baru Import')
            ->assertSee('skema baru, draft')
            ->assertSee('Seluruh baris valid');

        $this->actingAs($admin)
            ->post(route('competency-units.import.confirm'))
            ->assertRedirect(route('competency-units.index'));

        $scheme = Scheme::query()->where('code', 'SKM-IMPOR-BARU')->firstOrFail();
        $this->assertSame('Skema Baru Import', $scheme->name);
        $this->assertSame('okupasi', $scheme->type);
        $this->assertSame('1.2', $scheme->version);
        $this->assertSame(SchemeStatus::Draft, $scheme->status);
        $this->assertFalse($scheme->is_active);
        $this->assertNull($scheme->published_at);
        $this->assertSame('2026-01-01', $scheme->effective_from?->toDateString());
        $this->assertSame('2027-01-01', $scheme->effective_until?->toDateString());
        $this->assertSame('DOK-IMP-001', $scheme->document_number);

        $version = $scheme->versions()->where('is_current', true)->firstOrFail();
        $this->assertSame('1.2', $version->version);
        $this->assertSame($admin->id, $version->created_by);

        $unit = CompetencyUnit::query()->where('code', 'UNIT-BARU-001')->firstOrFail();
        $this->assertSame($scheme->id, $unit->scheme_id);
        $this->assertSame(2, $unit->elements()->count());
        $this->assertSame(['1', '2'], $unit->elements()->orderBy('sort_order')->pluck('code')->all());
        $this->assertSame(0, PerformanceCriterion::query()->count());

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'scheme.created',
            'entity_id' => $scheme->id,
            'entity_type' => $scheme->getMorphClass(),
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'competency.imported']);
    }

    public function test_import_new_scheme_validates_metadata_and_consistency(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $invalid = $this->csvContent([
            [
                'SKM-BARU-X', 'UNIT-X-001', 'Unit X', '', '', '', 'aktif',
                '1', 'Elemen X', '', '', '',
                'Skema X', 'jenis-salah', '1.0', '', '', '', '2027-01-01', '2026-01-01',
            ],
        ]);

        $this->actingAs($admin)
            ->post(route('competency-units.import.preview'), [
                'file' => UploadedFile::fake()->createWithContent('invalid-meta.csv', $invalid),
            ])
            ->assertOk()
            ->assertSee('Jenis skema harus')
            ->assertSee('tidak boleh sebelum');

        $this->actingAs($admin)
            ->post(route('competency-units.import.confirm'))
            ->assertSessionHasErrors('import');

        $this->assertSame(0, Scheme::query()->where('code', 'SKM-BARU-X')->count());

        $conflict = $this->csvContent([
            [
                'SKM-BARU-Y', 'UNIT-Y-001', 'Unit Y', '', '', '', 'aktif',
                '1', 'Elemen Satu', '', '', '',
                'Skema Y Satu', 'okupasi', '1.0', '', '', '', '', '',
            ],
            [
                'SKM-BARU-Y', 'UNIT-Y-001', 'Unit Y', '', '', '', 'aktif',
                '2', 'Elemen Dua', '', '', '',
                'Skema Y Dua', 'okupasi', '1.0', '', '', '', '', '',
            ],
        ]);

        $this->actingAs($admin)
            ->post(route('competency-units.import.preview'), [
                'file' => UploadedFile::fake()->createWithContent('conflict-meta.csv', $conflict),
            ])
            ->assertOk()
            ->assertSee('berbeda antar baris');

        $this->assertSame(0, Scheme::query()->where('code', 'SKM-BARU-Y')->count());
    }

    public function test_import_template_includes_scheme_columns(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);

        $response = $this->actingAs($admin)->get(route('competency-units.import.template'));

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('scheme_name', $content);
        $this->assertStringContainsString('scheme_effective_until', $content);
        $this->assertStringContainsString('Skema Contoh Import', $content);
    }

    public function test_export_units_and_hierarchy_are_authorized_and_contain_csv_data(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $direktur = $this->userWithRole(UserRole::Direktur);
        $asesor = $this->userWithRole(UserRole::Asesor);

        $scheme = Scheme::factory()->create(['code' => 'SKM-EXP-001', 'name' => 'Skema Export']);
        $unit = CompetencyUnit::factory()->create(['scheme_id' => $scheme->id, 'code' => 'UNIT-EXP-001']);
        $element = CompetencyElement::factory()->create(['competency_unit_id' => $unit->id, 'code' => 'E1']);
        PerformanceCriterion::factory()->create(['competency_element_id' => $element->id, 'code' => 'K1']);

        $response = $this->actingAs($admin)->get(route('competency-units.export.units'))->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('unit_code', $content);
        $this->assertStringContainsString('UNIT-EXP-001', $content);

        $hierarchy = $this->actingAs($direktur)->get(route('competency-units.export.hierarchy'))->assertOk();
        $hierarchyContent = $hierarchy->streamedContent();
        $this->assertStringContainsString('criteria_description', $hierarchyContent);
        $this->assertStringContainsString('UNIT-EXP-001', $hierarchyContent);

        $this->actingAs($asesor)->get(route('competency-units.export.units'))->assertForbidden();
        $this->actingAs($this->userWithRole(UserRole::AdminMitra))
            ->get(route('competency-units.export.units'))->assertForbidden();
    }

    public function test_role_scoping_limits_visible_units_for_assessor_and_asesi(): void
    {
        $asesorUser = $this->userWithRole(UserRole::Asesor);
        $assessor = Assessor::factory()->create(['user_id' => $asesorUser->id]);

        $authorized = Scheme::factory()->create(['name' => 'Skema Otorisasi Unit']);
        $unauthorized = Scheme::factory()->create(['name' => 'Skema Tanpa Otorisasi Unit']);
        $visibleUnit = CompetencyUnit::factory()->create(['scheme_id' => $authorized->id, 'title' => 'Unit Terlihat Asesor']);
        $hiddenUnit = CompetencyUnit::factory()->create(['scheme_id' => $unauthorized->id, 'title' => 'Unit Tersembunyi Asesor']);

        AssessorScheme::create([
            'assessor_id' => $assessor->id,
            'scheme_id' => $authorized->id,
            'assigned_at' => now()->subMonth()->toDateString(),
            'is_active' => true,
        ]);

        $this->actingAs($asesorUser)->get(route('competency-units.index'))
            ->assertOk()
            ->assertSee('Unit Terlihat Asesor')
            ->assertDontSee('Unit Tersembunyi Asesor');

        $this->actingAs($asesorUser)->get(route('competency-units.show', $visibleUnit))->assertOk();
        $this->actingAs($asesorUser)->get(route('competency-units.show', $hiddenUnit))->assertForbidden();

        // Asesi hanya melihat unit pada skema yang ia daftarkan.
        $asesi = $this->userWithRole(UserRole::Asesi);
        $scheme = Scheme::factory()->create(['name' => 'Skema Pendaftaran Asesi']);
        $otherScheme = Scheme::factory()->create(['name' => 'Skema Lain Asesi']);
        $asesiUnit = CompetencyUnit::factory()->create(['scheme_id' => $scheme->id, 'title' => 'Unit Milik Asesi']);
        $foreignUnit = CompetencyUnit::factory()->create(['scheme_id' => $otherScheme->id, 'title' => 'Unit Bukan Asesi']);

        Registration::factory()->create([
            'applicant_id' => Applicant::factory()->create(['user_id' => $asesi->id])->id,
            'scheme_id' => $scheme->id,
        ]);

        $this->actingAs($asesi)->get(route('competency-units.index'))
            ->assertOk()
            ->assertSee('Unit Milik Asesi')
            ->assertDontSee('Unit Bukan Asesi');

        $this->actingAs($asesi)->get(route('competency-units.show', $asesiUnit))->assertOk();
        $this->actingAs($asesi)->get(route('competency-units.show', $foreignUnit))->assertForbidden();
    }

    public function test_direktur_can_view_and_export_but_cannot_create_units(): void
    {
        $direktur = $this->userWithRole(UserRole::Direktur);
        $unit = CompetencyUnit::factory()->create();

        $this->actingAs($direktur)->get(route('competency-units.index'))->assertOk()->assertSee($unit->title);
        $this->actingAs($direktur)->get(route('competency-units.show', $unit))->assertOk();
        $this->actingAs($direktur)->get(route('competency-units.create'))->assertForbidden();
        $this->actingAs($direktur)->post(route('competency-units.store'), $this->unitPayload())->assertForbidden();
    }

    public function test_unit_pages_render_import_template_and_history(): void
    {
        $admin = $this->userWithRole(UserRole::AdminLsp);
        $unit = CompetencyUnit::factory()->create();

        $this->actingAs($admin)->get(route('competency-units.index'))->assertOk();
        $this->actingAs($admin)->get(route('competency-units.create'))->assertOk();
        $this->actingAs($admin)->get(route('competency-units.edit', $unit))->assertOk();
        $this->actingAs($admin)->get(route('competency-units.show', $unit))->assertOk();
        $this->actingAs($admin)->get(route('competency-units.import'))->assertOk();
        $this->actingAs($admin)->get(route('competency-units.import.history'))->assertOk();
        $this->actingAs($admin)->get(route('competency-units.import.template'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    private function userWithRole(UserRole $role, array $attributes = []): User
    {
        return User::factory()->withRole($role)->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function unitPayload(array $overrides = []): array
    {
        return array_merge([
            'scheme_id' => Scheme::factory()->create()->id,
            'code' => 'UNIT-'.fake()->unique()->numerify('######'),
            'title' => 'Unit Kompetensi Pengujian',
            'description' => 'Deskripsi unit pengujian.',
            'standard_reference' => 'SKKNI Pengujian',
            'standard_version' => '2018',
            'assessment_reference' => 'Observasi dan wawancara.',
            'sort_order' => null,
            'status' => CompetencyUnitStatus::Active->value,
        ], $overrides);
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function csvContent(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, CompetencyImportService::HEADERS);

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return $content;
    }
}
