<?php

namespace Tests\Feature\Assessor;

use App\Enums\AssessorStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\UserManagement\Jobs\ProcessAssessorImportJob;
use App\Modules\UserManagement\Models\AccountInvitation;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorAuthorizationHistory;
use App\Modules\UserManagement\Models\AssessorImportBatch;
use App\Modules\UserManagement\Models\AssessorScheme;
use App\Modules\UserManagement\Services\AssessorImportService;
use App\Support\Import\TemplateWriter;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssessorImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        Storage::fake('local');
    }

    public function test_templates_and_access_are_permission_and_role_guarded(): void
    {
        $adminLsp = $this->user(UserRole::AdminLsp);

        $this->actingAs($adminLsp)->get(route('assessors.import.index'))
            ->assertOk()
            ->assertSee('Import Asesor')
            ->assertSee('Riwayat Batch Import Asesor');

        $xlsx = $this->actingAs($adminLsp)->get(route('assessors.import.template'));
        $xlsx->assertOk();
        $this->assertStringContainsString('template-impor-asesor.xlsx', (string) $xlsx->headers->get('content-disposition'));
        $this->assertStringStartsWith('PK', $xlsx->streamedContent());

        $csv = $this->actingAs($adminLsp)->get(route('assessors.import.template', ['format' => 'csv']));
        $csv->assertOk();
        $this->assertStringContainsString('template-impor-asesor.csv', (string) $csv->headers->get('content-disposition'));
        $content = $csv->streamedContent();
        $this->assertStringContainsString('Nomor Identitas Asesor', $content);
        $this->assertStringContainsString('Skema Sertifikasi', $content);
        $this->assertStringContainsString('Tanggal Mulai Otorisasi', $content);

        $this->actingAs($adminLsp)->get(route('assessors.index'))
            ->assertOk()
            ->assertSee('Import Asesor');

        $mitraUser = $this->user(UserRole::AdminMitra, ['mitra_id' => Mitra::factory()->create()->id]);
        $mitraUser->givePermissionTo('assessors.create');

        foreach ([
            $mitraUser,
            $this->user(UserRole::AdminTuk, ['tuk_id' => \App\Modules\TUKManagement\Models\Tuk::factory()->create()->id]),
            $this->user(UserRole::Direktur),
            $this->user(UserRole::Asesor),
            $this->user(UserRole::Asesi),
        ] as $user) {
            $this->actingAs($user)->get(route('assessors.import.index'))->assertForbidden();
            $this->actingAs($user)->get(route('assessors.import.template'))->assertForbidden();
            $this->actingAs($user)->post(route('assessors.import.preview'))->assertForbidden();
        }
    }

    public function test_xlsx_import_creates_inactive_assessor_schemes_history_account_and_report(): void
    {
        $admin = $this->user(UserRole::AdminLsp);
        $schemeByCode = Scheme::factory()->create(['code' => 'SKM-IMP-01', 'name' => 'Skema Kode']);
        $schemeByName = Scheme::factory()->create(['code' => 'SKM-IMP-02', 'name' => 'Skema Nama Unik']);

        $xlsx = $this->assessorXlsx([
            $this->assessorRow([
                'registration_number' => 'ASR-IMP-0001',
                'name' => 'Asesor Impor Pertama',
                'national_id' => '3201010101014101',
                'email' => 'asesor.import1@example.test',
                'phone' => '081234570001',
                'address' => 'Jl. Asesor No. 1',
                'certificate_number' => 'SERT-IMP-0001',
                'competency_field' => 'Teknologi Informasi',
                'schemes' => 'SKM-IMP-01;Skema Nama Unik',
                'authorization_start' => '2026-01-01',
                'authorization_end' => '2027-01-01',
                'status' => 'Aktif',
                'notes' => 'Catatan impor asesor',
            ]),
        ]);

        $preview = $this->actingAs($admin)->post(route('assessors.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('asesor.xlsx', $xlsx),
            'mode' => 'add_only',
            'create_account' => '1',
        ]);

        $preview->assertOk()
            ->assertSee('Pratinjau Import Asesor')
            ->assertSee('Asesor Impor Pertama')
            ->assertSee('SKM-IMP-01');

        $batch = AssessorImportBatch::query()->firstOrFail();
        $this->assertSame('preview', $batch->status);
        $this->assertSame('assessor', $batch->import_type);
        $this->assertSame('xlsx', $batch->original_extension);
        $this->assertSame(1, $batch->total_rows);
        $this->assertSame(0, $batch->error_rows);
        Storage::disk('local')->assertExists($batch->path);

        // Batch asesor tidak terlihat sebagai batch asesi.
        $this->assertSame(0, \App\Modules\Applicants\Models\ApplicantImportBatch::query()->count());

        $this->actingAs($admin)
            ->post(route('assessors.import.confirm'), ['batch_token' => $batch->token])
            ->assertRedirect(route('assessors.import.index'))
            ->assertSessionHasNoErrors();

        $batch->refresh();
        $this->assertSame('completed', $batch->status);
        $this->assertSame(1, $batch->imported_rows);
        $this->assertSame(0, $batch->skipped_rows);
        $this->assertSame(0, $batch->error_rows);
        $this->assertNotNull($batch->report_path);
        Storage::disk('local')->assertExists($batch->report_path);

        $assessor = Assessor::query()->where('registration_number', 'ASR-IMP-0001')->firstOrFail();
        $this->assertSame('Asesor Impor Pertama', $assessor->name);
        $this->assertSame('3201010101014101', $assessor->national_id);
        $this->assertSame('SERT-IMP-0001', $assessor->certificate_number);
        $this->assertSame('Teknologi Informasi', $assessor->competency_field);
        $this->assertSame(AssessorStatus::Inactive, $assessor->status);
        $this->assertFalse($assessor->is_active);
        // Tanggal sertifikasi tidak pernah dikarang oleh sistem.
        $this->assertNull($assessor->certified_at);
        $this->assertNull($assessor->certificate_expires_at);

        // Akun hasil impor nonaktif, role hanya asesor, undangan aktivasi dibuat.
        $user = User::query()->where('email', 'asesor.import1@example.test')->firstOrFail();
        $this->assertFalse($user->is_active);
        $this->assertNull($user->email_verified_at);
        $this->assertSame(['asesor'], $user->getRoleNames()->all());
        $this->assertSame($user->id, $assessor->user_id);
        $this->assertDatabaseHas('account_invitations', [
            'user_id' => $user->id,
            'role' => 'asesor',
            'context' => 'assessor_import',
            'accepted_at' => null,
        ]);
        $this->assertSame(1, AccountInvitation::query()->count());

        // Relasi skema + tanggal otorisasi tersimpan benar.
        $authorizations = AssessorScheme::query()->where('assessor_id', $assessor->id)->get();
        $this->assertCount(2, $authorizations);
        $this->assertEqualsCanonicalizing(
            [$schemeByCode->id, $schemeByName->id],
            $authorizations->pluck('scheme_id')->all(),
        );

        foreach ($authorizations as $authorization) {
            $this->assertTrue($authorization->is_active);
            $this->assertSame('2026-01-01', $authorization->assigned_at?->format('Y-m-d'));
            $this->assertSame('2027-01-01', $authorization->expires_at?->format('Y-m-d'));
        }

        // Riwayat otorisasi: 1 impor + 2 otorisasi skema, status diminta aktif
        // tetapi status diterapkan tetap nonaktif.
        $histories = AssessorAuthorizationHistory::query()->where('assessor_id', $assessor->id)->get();
        $this->assertCount(3, $histories);
        $importedHistory = $histories->firstWhere('action', 'imported');
        $this->assertNotNull($importedHistory);
        $this->assertSame('active', $importedHistory->requested_status);
        $this->assertSame('inactive', $importedHistory->details['applied_status'] ?? null);
        $this->assertSame($batch->id, $importedHistory->batch_id);
        $this->assertSame(2, $histories->where('action', 'import_authorization')->count());
        $this->assertSame(2, $histories->whereNotNull('scheme_id')->count());

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'assessor.imported',
            'entity_id' => $assessor->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'assessor.import_confirmed',
            'entity_id' => $batch->id,
        ]);
        $importLog = AuditLog::query()->where('action', 'assessor.imported')->where('entity_id', $assessor->id)->firstOrFail();
        $this->assertSame('csv_import', $importLog->new_values['source']);
        $this->assertSame($batch->token, $importLog->new_values['batch_token']);
        $this->assertSame('active', $importLog->new_values['requested_status']);
        $this->assertEqualsCanonicalizing(
            [$schemeByCode->id, $schemeByName->id],
            $importLog->new_values['scheme_ids'],
        );

        $report = $this->actingAs($admin)->get(route('assessors.import.report', ['token' => $batch->token]));
        $report->assertOk();
        $this->assertStringContainsString('laporan-impor-asesor-', (string) $report->headers->get('content-disposition'));
        $reportContent = $report->streamedContent();
        $this->assertStringContainsString('berhasil', $reportContent);
        $this->assertStringContainsString('Asesor Impor Pertama', $reportContent);
        $this->assertStringContainsString('active', $reportContent);
        $this->assertDatabaseHas('audit_logs', ['action' => 'assessor.import_report_downloaded']);
    }

    public function test_partial_import_reports_invalid_duplicates_and_rejects_other_role_email(): void
    {
        $admin = $this->user(UserRole::AdminLsp);
        $scheme = Scheme::factory()->create(['code' => 'SKM-PART-01', 'name' => 'Skema Parsial']);
        $existing = Assessor::factory()->create([
            'registration_number' => 'ASR-LAMA-01',
            'name' => 'Asesor Lama',
            'national_id' => '3201010101014201',
            'email' => 'asesor.lama@example.test',
            'status' => AssessorStatus::Active,
            'is_active' => true,
        ]);
        $otherRoleUser = $this->user(UserRole::AdminLsp, ['email' => 'bukan.asesor@example.test']);

        $csv = $this->assessorCsv([
            // Duplikat nomor identitas di database pada mode add_only.
            $this->assessorRow([
                'registration_number' => 'ASR-LAMA-01',
                'name' => 'Coba Timpa',
                'national_id' => '3201010101014209',
                'email' => 'coba.timpa@example.test',
            ]),
            // Skema tidak dikenal + status tidak dikenal + tanggal tidak valid.
            $this->assessorRow([
                'registration_number' => 'ASR-BAD-01',
                'name' => 'Asesor Salah',
                'national_id' => '3201010101014202',
                'email' => 'asesor.salah@example.test',
                'schemes' => 'SKM-TIDAK-ADA',
                'authorization_start' => '2026-02-01',
                'authorization_end' => '2026-01-01',
                'status' => 'status-aneh',
            ]),
            // Email milik akun role lain ditolak.
            $this->assessorRow([
                'registration_number' => 'ASR-BAD-02',
                'name' => 'Asesor Email Bentrok',
                'national_id' => '3201010101014203',
                'email' => 'bukan.asesor@example.test',
            ]),
            // Baris valid.
            $this->assessorRow([
                'registration_number' => 'ASR-BARU-01',
                'name' => 'Asesor Baru Valid',
                'national_id' => '3201010101014204',
                'email' => 'asesor.valid@example.test',
                'schemes' => 'SKM-PART-01',
                'status' => 'active',
            ]),
            // Duplikat di dalam berkas.
            $this->assessorRow([
                'registration_number' => 'ASR-BARU-01',
                'name' => 'Duplikat Berkas',
                'national_id' => '3201010101014205',
                'email' => 'duplikat.berkas@example.test',
            ]),
        ]);

        $this->actingAs($admin)->post(route('assessors.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('campuran.csv', $csv),
            'mode' => 'add_only',
            'create_account' => '1',
        ])
            ->assertOk()
            ->assertSee('Nomor identitas asesor sudah terdaftar di database')
            ->assertSee('Skema sertifikasi tidak dikenal')
            ->assertSee('Status asesor tidak dikenal')
            ->assertSee('Tanggal akhir otorisasi tidak boleh sebelum tanggal mulai')
            ->assertSee('Email sudah digunakan akun dengan role lain')
            ->assertSee('Nomor identitas asesor duplikat di dalam berkas');

        $batch = AssessorImportBatch::query()->firstOrFail();
        $this->assertSame(5, $batch->total_rows);
        $this->assertSame(4, $batch->error_rows);
        $this->assertSame(1, $batch->summary['valid_rows']);

        $this->actingAs($admin)
            ->post(route('assessors.import.confirm'), ['batch_token' => $batch->token])
            ->assertRedirect(route('assessors.import.index'));

        $batch->refresh();
        $this->assertSame('completed', $batch->status);
        $this->assertSame(1, $batch->imported_rows);
        $this->assertSame(0, $batch->updated_rows);
        $this->assertSame(4, $batch->skipped_rows);
        $this->assertSame(4, $batch->error_rows);
        $this->assertCount(4, $batch->errors);

        // Data lama tidak tertimpa.
        $existing->refresh();
        $this->assertSame('Asesor Lama', $existing->name);
        $this->assertSame('asesor.lama@example.test', $existing->email);
        $this->assertSame(AssessorStatus::Active, $existing->status);

        $created = Assessor::query()->where('registration_number', 'ASR-BARU-01')->firstOrFail();
        $this->assertSame('Asesor Baru Valid', $created->name);
        $this->assertSame(AssessorStatus::Inactive, $created->status);
        $this->assertFalse($created->is_active);
        $this->assertNull($created->certificate_number);
        $this->assertSame($scheme->id, $created->assessorSchemes()->firstOrFail()->scheme_id);

        // Hanya baris valid yang membuat akun/undangan.
        $this->assertSame(1, User::query()->where('email', 'asesor.valid@example.test')->count());
        $this->assertSame(1, AccountInvitation::query()->count());
        $this->assertDatabaseMissing('assessors', ['registration_number' => 'ASR-BAD-01']);
        $this->assertDatabaseMissing('assessors', ['registration_number' => 'ASR-BAD-02']);

        $report = $this->actingAs($admin)->get(route('assessors.import.report', ['token' => $batch->token]));
        $content = $report->streamedContent();
        $this->assertStringContainsString('gagal', $content);
        $this->assertStringContainsString('tidak dikenal', $content);
        $this->assertStringContainsString('Asesor Baru Valid', $content);
        $this->assertStringNotContainsString('SERT-ASR-', $content);
    }

    public function test_update_limited_updates_allowed_profile_fields_and_adds_authorization_history_only(): void
    {
        $admin = $this->user(UserRole::AdminLsp);
        $scheme = Scheme::factory()->create(['code' => 'SKM-UPD-01', 'name' => 'Skema Update']);
        $assessor = Assessor::factory()->create([
            'registration_number' => 'ASR-UPD-01',
            'name' => 'Nama Asesor Tetap',
            'national_id' => '3201010101014301',
            'email' => 'asesor.update@example.test',
            'phone' => '081111111111',
            'address' => 'Alamat Lama',
            'competency_field' => 'Bidang Lama',
            'status' => AssessorStatus::Active,
            'is_active' => true,
            'notes' => 'Catatan lama',
        ]);

        $csv = $this->assessorCsv([
            $this->assessorRow([
                'registration_number' => 'ASR-UPD-01',
                'name' => 'Nama Baru Tidak Boleh Menimpa',
                'national_id' => '3201010101014399',
                'email' => 'asesor.update.baru@example.test',
                'phone' => '082222222222',
                'address' => 'Alamat Baru',
                'competency_field' => 'Bidang Baru',
                'schemes' => 'SKM-UPD-01',
                'authorization_start' => '2026-03-01',
                'authorization_end' => '2027-03-01',
                'status' => 'inactive',
                'notes' => 'Catatan baru',
            ]),
        ]);

        $preview = $this->actingAs($admin)->post(route('assessors.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('update.csv', $csv),
            'mode' => 'update_limited',
            'create_account' => '0',
        ]);

        $preview->assertOk()->assertSee('Perbarui terbatas');

        $batch = AssessorImportBatch::query()->firstOrFail();
        $this->assertSame('update_limited', $batch->mode);
        $this->assertSame(1, $batch->summary['update_rows']);
        $this->assertSame(0, $batch->summary['create_rows']);

        $this->actingAs($admin)
            ->post(route('assessors.import.confirm'), ['batch_token' => $batch->token])
            ->assertRedirect(route('assessors.import.index'));

        $batch->refresh();
        $this->assertSame(1, $batch->updated_rows);
        $this->assertSame(0, $batch->imported_rows);
        $this->assertSame(0, $batch->skipped_rows);

        $assessor->refresh();
        $this->assertSame('Nama Asesor Tetap', $assessor->name);
        $this->assertSame('ASR-UPD-01', $assessor->registration_number);
        $this->assertSame('3201010101014301', $assessor->national_id);
        $this->assertSame('asesor.update.baru@example.test', $assessor->email);
        $this->assertSame('082222222222', $assessor->phone);
        $this->assertSame('Alamat Baru', $assessor->address);
        $this->assertSame('Bidang Baru', $assessor->competency_field);
        $this->assertSame('Catatan baru', $assessor->notes);

        // Status yang diminta pada berkas tidak mengubah status asesor lama.
        $this->assertSame(AssessorStatus::Active, $assessor->status);
        $this->assertTrue($assessor->is_active);

        $authorization = AssessorScheme::query()
            ->where('assessor_id', $assessor->id)
            ->where('scheme_id', $scheme->id)
            ->firstOrFail();
        $this->assertSame('2026-03-01', $authorization->assigned_at?->format('Y-m-d'));
        $this->assertSame('2027-03-01', $authorization->expires_at?->format('Y-m-d'));
        $this->assertTrue($authorization->is_active);

        $history = AssessorAuthorizationHistory::query()->where('assessor_id', $assessor->id)->get();
        $this->assertGreaterThanOrEqual(2, $history->count());
        $this->assertTrue($history->contains('action', 'import_updated'));
        $this->assertTrue($history->contains('action', 'import_authorization'));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'assessor.import_updated',
            'entity_id' => $assessor->id,
        ]);
        $this->assertSame(0, AccountInvitation::query()->count());

        // Mode add_only melaporkan duplikat dan tidak menimpa.
        $this->actingAs($admin)->post(route('assessors.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('update-lagi.csv', $csv),
            'mode' => 'add_only',
            'create_account' => '0',
        ])->assertOk()->assertSee('Nomor identitas asesor sudah terdaftar di database');

        $second = AssessorImportBatch::query()->latest('id')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('assessors.import.confirm'), ['batch_token' => $second->token])
            ->assertRedirect(route('assessors.import.index'));
        $this->assertSame(1, $second->fresh()->skipped_rows);
        $this->assertSame('082222222222', $assessor->fresh()->phone);
    }

    public function test_manual_mapping_flow_and_required_mapping_validation(): void
    {
        $admin = $this->user(UserRole::AdminLsp);
        $scheme = Scheme::factory()->create(['code' => 'SKM-MAP-01', 'name' => 'Skema Mapping']);
        $csv = "K1,K2,K3,K4,K5\n"
            ."ASR-MAP-01,Asesor Mapping,3201010101014401,asesor.mapping@example.test,SKM-MAP-01\n";

        $response = $this->actingAs($admin)->post(route('assessors.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('mapping.csv', $csv),
        ]);

        $response->assertOk()
            ->assertSee('Pemetaan Kolom Import Asesor')
            ->assertSee('K1');

        $batch = AssessorImportBatch::query()->firstOrFail();
        $this->assertSame('mapping', $batch->status);

        $this->actingAs($admin)->from(route('assessors.import.index'))->post(route('assessors.import.mapping'), [
            'batch_token' => $batch->token,
            'mapping' => ['name' => 1],
        ])->assertRedirect(route('assessors.import.index'))->assertSessionHasErrors('mapping');

        $mapped = $this->actingAs($admin)->post(route('assessors.import.mapping'), [
            'batch_token' => $batch->token,
            'mapping' => [
                'registration_number' => 0,
                'name' => 1,
                'national_id' => 2,
                'email' => 3,
                'schemes' => 4,
            ],
            'mode' => 'add_only',
        ]);

        $mapped->assertOk()
            ->assertSee('Pratinjau Import Asesor')
            ->assertSee('Asesor Mapping')
            ->assertSee('SKM-MAP-01');

        $this->actingAs($admin)
            ->post(route('assessors.import.confirm'), ['batch_token' => $batch->token])
            ->assertRedirect(route('assessors.import.index'));

        $assessor = Assessor::query()->where('registration_number', 'ASR-MAP-01')->firstOrFail();
        $this->assertSame('Asesor Mapping', $assessor->name);
        $this->assertSame(AssessorStatus::Inactive, $assessor->status);
        $this->assertSame($scheme->id, $assessor->assessorSchemes()->firstOrFail()->scheme_id);
    }

    public function test_invalid_files_and_cross_type_report_tokens_are_rejected(): void
    {
        $admin = $this->user(UserRole::AdminLsp);

        $this->actingAs($admin)->post(route('assessors.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('virus.exe', 'MZ binary'),
        ])->assertSessionHasErrors('file');

        $this->actingAs($admin)->post(route('assessors.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('kosong.csv', ''),
        ])->assertSessionHasErrors('file');

        $this->actingAs($admin)->post(route('assessors.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('rusak.xlsx', 'bukan zip'),
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, AssessorImportBatch::query()->count());
        $this->assertSame(0, Assessor::query()->count());

        // Token batch asesi tidak dapat dipakai pada route laporan asesor.
        $applicantBatch = \App\Modules\Applicants\Models\ApplicantImportBatch::create([
            'token' => str_repeat('a', 48),
            'user_id' => $admin->id,
            'original_name' => 'asesi.csv',
            'original_extension' => 'csv',
            'file_size' => 10,
            'disk' => 'local',
            'path' => 'applicants/imports/tidak-ada.csv',
            'status' => 'completed',
            'mode' => 'add_only',
        ]);

        $this->actingAs($admin)
            ->get(route('assessors.import.report', ['token' => $applicantBatch->token]))
            ->assertNotFound();
    }

    public function test_large_batch_is_queued_and_processed_by_job_with_consistent_report(): void
    {
        config()->set('sim_serti.assessor_import_queue_threshold', 1);
        config()->set('sim_serti.assessor_import_chunk_size', 1);

        $admin = $this->user(UserRole::AdminLsp);
        $csv = $this->assessorCsv([
            $this->assessorRow([
                'registration_number' => 'ASR-BIG-01',
                'name' => 'Asesor Antre Satu',
                'national_id' => '3201010101014501',
                'email' => 'asesor.antre1@example.test',
            ]),
            $this->assessorRow([
                'registration_number' => 'ASR-BIG-02',
                'name' => 'Asesor Antre Dua',
                'national_id' => '3201010101014502',
                'email' => 'asesor.antre2@example.test',
            ]),
        ]);

        $this->actingAs($admin)->post(route('assessors.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('besar.csv', $csv),
            'create_account' => '0',
        ])->assertOk();

        $batch = AssessorImportBatch::query()->firstOrFail();

        Queue::fake();
        $this->actingAs($admin)
            ->post(route('assessors.import.confirm'), ['batch_token' => $batch->token])
            ->assertRedirect(route('assessors.import.index'))
            ->assertSessionHas('success');

        Queue::assertPushed(ProcessAssessorImportJob::class, fn (ProcessAssessorImportJob $job): bool => $job->batchId === $batch->id);
        $batch->refresh();
        $this->assertSame('queued', $batch->status);
        $this->assertSame(0, Assessor::query()->count());

        (new ProcessAssessorImportJob($batch->id))->handle(app(AssessorImportService::class));

        $batch->refresh();
        $this->assertSame('completed', $batch->status);
        $this->assertSame(2, $batch->imported_rows);
        $this->assertSame(0, $batch->skipped_rows);
        $this->assertSame(2, Assessor::query()->count());
        $this->assertNotNull($batch->report_path);
        Storage::disk('local')->assertExists($batch->report_path);
    }

    /**
     * @param  list<array<string, string>>  $rows
     */
    private function assessorCsv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, AssessorImportService::TEMPLATE_LABELS);

        foreach ($rows as $row) {
            $line = [];

            foreach (AssessorImportService::TEMPLATE_FIELDS as $field) {
                $line[] = $row[$field] ?? '';
            }

            fputcsv($handle, $line);
        }

        rewind($handle);
        $content = (string) stream_get_contents($handle);
        fclose($handle);

        return $content;
    }

    /**
     * @param  list<array<string, string>>  $rows
     */
    private function assessorXlsx(array $rows): string
    {
        $matrix = [];

        foreach ($rows as $row) {
            $line = [];

            foreach (AssessorImportService::TEMPLATE_FIELDS as $field) {
                $line[] = $row[$field] ?? '';
            }

            $matrix[] = $line;
        }

        return app(TemplateWriter::class)->xlsx(AssessorImportService::TEMPLATE_LABELS, $matrix);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function assessorRow(array $overrides = []): array
    {
        return array_merge([
            'registration_number' => 'ASR-IMP-9999',
            'name' => 'Asesor Contoh',
            'national_id' => '3201010101019999',
            'email' => 'asesor.contoh@example.test',
            'phone' => '081234567890',
            'address' => 'Jl. Asesor Contoh',
            'certificate_number' => '',
            'competency_field' => 'Bidang Umum',
            'schemes' => '',
            'authorization_start' => '',
            'authorization_end' => '',
            'status' => '',
            'notes' => '',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function user(UserRole $role, array $attributes = []): User
    {
        return User::factory()->withRole($role)->create($attributes);
    }
}
