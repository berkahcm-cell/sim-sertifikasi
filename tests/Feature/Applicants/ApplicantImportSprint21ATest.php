<?php

namespace Tests\Feature\Applicants;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Jobs\ProcessApplicantImportJob;
use App\Modules\Applicants\Models\ApplicantImportBatch;
use App\Modules\Applicants\Services\ApplicantImportService;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\UserManagement\Models\AccountInvitation;
use App\Support\Import\TemplateWriter;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicantImportSprint21ATest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        Storage::fake('local');
    }

    public function test_templates_access_and_menu_guards(): void
    {
        $adminLsp = $this->user(UserRole::AdminLsp);
        $adminMitra = $this->user(UserRole::AdminMitra, ['mitra_id' => Mitra::factory()->create()->id]);

        $csv = $this->actingAs($adminLsp)->get(route('applicants.import.template'));
        $csv->assertOk();
        $this->assertStringContainsString('attachment; filename=template-impor-asesi.csv', (string) $csv->headers->get('content-disposition'));
        $this->assertStringContainsString('nik,name,email,phone', $csv->streamedContent());

        $ringkas = $this->actingAs($adminLsp)->get(route('applicants.import.template', ['variant' => 'ringkas']));
        $ringkas->assertOk();
        $this->assertStringContainsString('Nama Lengkap', $ringkas->streamedContent());
        $this->assertStringContainsString('Instansi/Perusahaan', $ringkas->streamedContent());

        $xlsx = $this->actingAs($adminLsp)->get(route('applicants.import.template', ['format' => 'xlsx']));
        $xlsx->assertOk();
        $this->assertStringContainsString('template-impor-asesi.xlsx', (string) $xlsx->headers->get('content-disposition'));
        $this->assertStringStartsWith('PK', $xlsx->streamedContent());

        $this->actingAs($adminLsp)->get(route('applicants.import.index'))
            ->assertOk()
            ->assertSee('Impor Data Asesi')
            ->assertSee('Import Asesi')
            ->assertSee('Riwayat Batch Impor');

        // Admin Mitra tanpa permission eksplisit ditolak.
        $this->actingAs($adminMitra)->get(route('applicants.import.index'))->assertForbidden();

        // Admin Mitra dengan permission eksplisit diizinkan.
        $adminMitra->givePermissionTo('applicants.import');
        $this->actingAs($adminMitra)->get(route('applicants.import.index'))->assertOk();

        foreach ([
            $this->user(UserRole::AdminTuk, ['tuk_id' => \App\Modules\TUKManagement\Models\Tuk::factory()->create()->id]),
            $this->user(UserRole::Direktur),
            $this->user(UserRole::Asesor),
            $this->user(UserRole::Asesi),
        ] as $user) {
            $this->actingAs($user)->get(route('applicants.import.index'))->assertForbidden();
            $this->actingAs($user)->post(route('applicants.import.preview'))->assertForbidden();
        }
    }

    public function test_xlsx_preview_confirm_creates_applicants_inactive_accounts_and_report(): void
    {
        $admin = $this->user(UserRole::AdminLsp);
        $xlsx = $this->ringkasXlsx([
            $this->ringkasRow([
                'nik' => '3201010101013101',
                'name' => 'Asesi Ringkas Satu',
                'email' => 'ringkas.satu@example.test',
                'phone' => '081234560001',
                'address' => 'Jl. Ringkas No. 1',
                'education_level' => 'S1',
                'occupation' => 'Analis',
                'institution_name' => 'PT Ringkas',
            ]),
            $this->ringkasRow([
                'nik' => '3201010101013102',
                'name' => 'Asesi Ringkas Dua',
                'email' => 'ringkas.dua@example.test',
                'phone' => '081234560002',
                'birth_date' => '1994-02-03',
                'gender' => 'P',
            ]),
        ]);

        $preview = $this->actingAs($admin)->post(route('applicants.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('asesi-ringkas.xlsx', $xlsx),
            'mode' => 'add_only',
            'create_account' => '1',
        ]);

        $preview->assertOk()
            ->assertSee('Pratinjau Impor Data Asesi')
            ->assertSee('Asesi Ringkas Satu')
            ->assertSee('Asesi Ringkas Dua');

        $batch = ApplicantImportBatch::query()->firstOrFail();
        $this->assertSame('preview', $batch->status);
        $this->assertSame('xlsx', $batch->original_extension);
        $this->assertSame(2, $batch->total_rows);
        $this->assertSame(0, $batch->error_rows);
        $this->assertSame($admin->id, $batch->user_id);
        $this->assertNotNull($batch->mapping);
        Storage::disk('local')->assertExists($batch->path);

        $this->actingAs($admin)
            ->post(route('applicants.import.confirm'), ['batch_token' => $batch->token])
            ->assertRedirect(route('applicants.import.index'))
            ->assertSessionHasNoErrors();

        $batch->refresh();
        $this->assertSame('completed', $batch->status);
        $this->assertSame(2, $batch->imported_rows);
        $this->assertSame(0, $batch->updated_rows);
        $this->assertSame(0, $batch->skipped_rows);
        $this->assertSame(0, $batch->error_rows);
        $this->assertNotNull($batch->report_path);
        Storage::disk('local')->assertExists($batch->report_path);

        $first = Applicant::query()->where('nik', '3201010101013101')->firstOrFail();
        $this->assertSame('Asesi Ringkas Satu', $first->name);
        $this->assertSame('S1', $first->education_level);
        $this->assertSame('Analis', $first->occupation);
        $this->assertSame('PT Ringkas', $first->institution_name);
        $this->assertSame('Jl. Ringkas No. 1', $first->address);
        $this->assertSame('WNI', $first->citizenship);
        $this->assertSame(0, \App\Modules\Registration\Models\Registration::query()->count());

        $user = User::query()->where('email', 'ringkas.satu@example.test')->firstOrFail();
        $this->assertFalse($user->is_active);
        $this->assertNull($user->email_verified_at);
        $this->assertSame(['asesi'], $user->getRoleNames()->all());
        $this->assertSame($user->id, $first->user_id);
        $this->assertDatabaseHas('account_invitations', [
            'user_id' => $user->id,
            'role' => 'asesi',
            'context' => 'applicant_import',
            'accepted_at' => null,
        ]);
        $this->assertSame(2, AccountInvitation::query()->count());

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'applicant.imported',
            'entity_id' => $first->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'applicant.import_confirmed',
            'entity_id' => $batch->id,
        ]);

        $report = $this->actingAs($admin)->get(route('applicants.import.report', ['token' => $batch->token]));
        $report->assertOk();
        $reportContent = $report->streamedContent();
        $this->assertStringContainsString('berhasil', $reportContent);
        $this->assertStringContainsString('Asesi Ringkas Satu', $reportContent);
        $this->assertStringContainsString('************3101', $reportContent);
        $this->assertStringNotContainsString('3201010101013101', $reportContent);
        $this->assertDatabaseHas('audit_logs', ['action' => 'applicant.import_report_downloaded']);
    }

    public function test_partial_import_reports_duplicates_invalid_rows_and_does_not_overwrite(): void
    {
        $admin = $this->user(UserRole::AdminLsp);
        $existing = Applicant::factory()->create([
            'nik' => '3201010101013201',
            'email' => 'lama@example.test',
            'name' => 'Asesi Lama',
            'phone' => '081111111111',
            'address' => 'Alamat Lama',
        ]);

        $csv = $this->ringkasCsv([
            $this->ringkasRow([
                'nik' => '3201010101013201',
                'name' => 'Coba Timpa Lama',
                'email' => 'lama@example.test',
                'phone' => '089999999999',
            ]),
            $this->ringkasRow([
                'nik' => '12345',
                'name' => '',
                'email' => 'bukan-email',
                'phone' => 'abc',
                'birth_date' => now()->addDay()->toDateString(),
                'education_level' => 'XYZ',
            ]),
            $this->ringkasRow([
                'nik' => '3201010101013202',
                'name' => 'Asesi Valid Baru',
                'email' => 'valid.baru@example.test',
                'phone' => '081234560003',
            ]),
            $this->ringkasRow([
                'nik' => '3201010101013202',
                'name' => 'Duplikat Dalam Berkas',
                'email' => 'valid.baru@example.test',
                'phone' => '081234560004',
            ]),
        ]);

        $this->actingAs($admin)->post(route('applicants.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('campuran.csv', $csv),
            'mode' => 'add_only',
        ])
            ->assertOk()
            ->assertSee('NIK sudah terdaftar di database')
            ->assertSee('NIK harus 16 digit angka')
            ->assertSee('NIK duplikat di dalam berkas')
            ->assertSee('Email duplikat di dalam berkas');

        $batch = ApplicantImportBatch::query()->firstOrFail();
        $this->assertSame(4, $batch->total_rows);
        $this->assertSame(3, $batch->error_rows);
        $this->assertSame(1, $batch->summary['valid_rows']);

        $this->actingAs($admin)
            ->post(route('applicants.import.confirm'), ['batch_token' => $batch->token])
            ->assertRedirect(route('applicants.import.index'));

        $batch->refresh();
        $this->assertSame('completed', $batch->status);
        $this->assertSame(1, $batch->imported_rows);
        $this->assertSame(0, $batch->updated_rows);
        $this->assertSame(3, $batch->skipped_rows);
        $this->assertSame(3, $batch->error_rows);
        $this->assertCount(3, $batch->errors);

        // Data lama tidak tertimpa.
        $existing->refresh();
        $this->assertSame('Asesi Lama', $existing->name);
        $this->assertSame('081111111111', $existing->phone);
        $this->assertSame('Alamat Lama', $existing->address);
        $this->assertSame(2, Applicant::query()->count());
        $this->assertDatabaseHas('applicants', [
            'nik' => '3201010101013202',
            'name' => 'Asesi Valid Baru',
        ]);
        $this->assertDatabaseMissing('applicants', ['name' => 'Duplikat Dalam Berkas']);
        $this->assertDatabaseMissing('applicants', ['name' => 'Coba Timpa Lama']);

        // Hanya baris valid yang membuat akun/undangan.
        $this->assertSame(1, User::query()->where('email', 'valid.baru@example.test')->count());
        $this->assertSame(0, User::query()->where('email', 'lama@example.test')->count());
        $this->assertSame(1, AccountInvitation::query()->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'applicant.imported')->count());

        $report = $this->actingAs($admin)->get(route('applicants.import.report', ['token' => $batch->token]));
        $content = $report->streamedContent();
        $reportLines = array_values(array_filter(explode("\n", trim($content)), static fn (string $line): bool => $line !== ''));
        $this->assertCount(5, $reportLines); // header + 4 baris laporan
        $this->assertStringContainsString('duplikat', strtolower($content));
        $this->assertStringContainsString('gagal', $content);
    }

    public function test_update_limited_updates_only_allowed_columns_and_preserves_identity_and_blank_values(): void
    {
        $admin = $this->user(UserRole::AdminLsp);
        $existing = Applicant::factory()->create([
            'nik' => '3201010101013301',
            'name' => 'Nama Identitas Tetap',
            'email' => 'identitas.tetap@example.test',
            'phone' => '081111111111',
            'address' => 'Alamat Lama Tetap',
            'education_level' => 'SMA',
            'occupation' => 'Pekerjaan Lama',
            'institution_name' => 'Instansi Lama',
        ]);

        $csv = $this->ringkasCsv([
            $this->ringkasRow([
                'nik' => '3201010101013301',
                'name' => 'Nama Baru Tidak Boleh Menimpa',
                'email' => 'email.baru@example.test',
                'phone' => '082222222222',
                'address' => '',
                'education_level' => 'S1',
                'occupation' => 'Pekerjaan Baru',
                'institution_name' => 'Instansi Baru',
            ]),
        ]);

        $preview = $this->actingAs($admin)->post(route('applicants.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('update.csv', $csv),
            'mode' => 'update_limited',
            'create_account' => '0',
        ]);
        $preview->assertOk()->assertSee('Perbarui terbatas');

        $batch = ApplicantImportBatch::query()->firstOrFail();
        $this->assertSame('update_limited', $batch->mode);
        $this->assertSame(1, $batch->summary['update_rows']);
        $this->assertSame(0, $batch->summary['create_rows']);

        $this->actingAs($admin)
            ->post(route('applicants.import.confirm'), ['batch_token' => $batch->token])
            ->assertRedirect(route('applicants.import.index'));

        $batch->refresh();
        $this->assertSame(1, $batch->imported_rows + $batch->updated_rows);
        $this->assertSame(1, $batch->updated_rows);
        $this->assertSame(0, $batch->skipped_rows);

        $existing->refresh();
        $this->assertSame('Nama Identitas Tetap', $existing->name);
        $this->assertSame('identitas.tetap@example.test', $existing->email);
        $this->assertSame('3201010101013301', $existing->nik);
        $this->assertSame('082222222222', $existing->phone);
        $this->assertSame('Alamat Lama Tetap', $existing->address);
        $this->assertSame('S1', $existing->education_level);
        $this->assertSame('Pekerjaan Baru', $existing->occupation);
        $this->assertSame('Instansi Baru', $existing->institution_name);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'applicant.import_updated',
            'entity_id' => $existing->id,
        ]);

        // Pada mode add_only baris yang sama dilaporkan duplikat dan tidak menimpa.
        $this->actingAs($admin)->post(route('applicants.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('update-lagi.csv', $csv),
            'mode' => 'add_only',
            'create_account' => '0',
        ])->assertOk()->assertSee('NIK sudah terdaftar di database');

        $second = ApplicantImportBatch::query()->latest('id')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('applicants.import.confirm'), ['batch_token' => $second->token])
            ->assertRedirect(route('applicants.import.index'));
        $second->refresh();
        $this->assertSame(1, $second->skipped_rows);
        $this->assertSame('082222222222', $existing->fresh()->phone);
    }

    public function test_manual_mapping_flow_and_required_mapping_validation(): void
    {
        $admin = $this->user(UserRole::AdminLsp);
        $csv = "Kolom A,Kolom B,Kolom C,Kolom D,Kolom E,Kolom F\n"
            ."3201010101013401,Asesi Mapping,asesi.mapping@example.test,081234560005,Jl. Mapping No. 5,S1\n";

        $response = $this->actingAs($admin)->post(route('applicants.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('mapping.csv', $csv),
        ]);

        $response->assertOk()
            ->assertSee('Pemetaan Kolom Impor Asesi')
            ->assertSee('Kolom A');

        $batch = ApplicantImportBatch::query()->firstOrFail();
        $this->assertSame('mapping', $batch->status);

        // Pemetaan tanpa kolom wajib ditolak.
        $this->actingAs($admin)->from(route('applicants.import.index'))->post(route('applicants.import.mapping'), [
            'batch_token' => $batch->token,
            'mapping' => ['name' => 1],
        ])->assertRedirect(route('applicants.import.index'))->assertSessionHasErrors('mapping');

        $mapped = $this->actingAs($admin)->post(route('applicants.import.mapping'), [
            'batch_token' => $batch->token,
            'mapping' => [
                'nik' => 0,
                'name' => 1,
                'email' => 2,
                'phone' => 3,
                'address' => 4,
                'education_level' => 5,
            ],
            'mode' => 'add_only',
        ]);

        $mapped->assertOk()
            ->assertSee('Pratinjau Impor Data Asesi')
            ->assertSee('Asesi Mapping');

        $batch->refresh();
        $this->assertSame('preview', $batch->status);
        $this->assertSame(1, $batch->summary['valid_rows']);

        $this->actingAs($admin)
            ->post(route('applicants.import.confirm'), ['batch_token' => $batch->token])
            ->assertRedirect(route('applicants.import.index'));

        $applicant = Applicant::query()->where('nik', '3201010101013401')->firstOrFail();
        $this->assertSame('Asesi Mapping', $applicant->name);
        $this->assertSame('Jl. Mapping No. 5', $applicant->address);
        $this->assertSame('S1', $applicant->education_level);
    }

    public function test_invalid_files_are_rejected(): void
    {
        $admin = $this->user(UserRole::AdminLsp);

        $this->actingAs($admin)->post(route('applicants.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('virus.exe', 'MZ binary'),
        ])->assertSessionHasErrors('file');

        $this->actingAs($admin)->post(route('applicants.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('kosong.csv', ''),
        ])->assertSessionHasErrors('file');

        $this->actingAs($admin)->post(route('applicants.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('rusak.xlsx', 'bukan zip sama sekali'),
        ])->assertSessionHasErrors('file');

        $this->actingAs($admin)->post(route('applicants.import.preview'), [
            'file' => UploadedFile::fake()->create('terlalu-besar.csv', 6000),
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, ApplicantImportBatch::query()->count());
        $this->assertSame(0, Applicant::query()->count());
    }

    public function test_large_batch_is_queued_and_processed_by_job_with_consistent_report(): void
    {
        config()->set('sim_serti.applicant_import_queue_threshold', 1);
        config()->set('sim_serti.applicant_import_chunk_size', 1);

        $admin = $this->user(UserRole::AdminLsp);
        $csv = $this->ringkasCsv([
            $this->ringkasRow([
                'nik' => '3201010101013501',
                'name' => 'Antre Satu',
                'email' => 'antre.satu@example.test',
                'phone' => '081234560006',
            ]),
            $this->ringkasRow([
                'nik' => '3201010101013502',
                'name' => 'Antre Dua',
                'email' => 'antre.dua@example.test',
                'phone' => '081234560007',
            ]),
        ]);

        $this->actingAs($admin)->post(route('applicants.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('besar.csv', $csv),
        ])->assertOk();

        $batch = ApplicantImportBatch::query()->firstOrFail();

        Queue::fake();
        $this->actingAs($admin)
            ->post(route('applicants.import.confirm'), ['batch_token' => $batch->token])
            ->assertRedirect(route('applicants.import.index'))
            ->assertSessionHas('success');

        Queue::assertPushed(ProcessApplicantImportJob::class, fn (ProcessApplicantImportJob $job): bool => $job->batchId === $batch->id);
        $batch->refresh();
        $this->assertSame('queued', $batch->status);
        $this->assertSame(0, Applicant::query()->count());

        (new ProcessApplicantImportJob($batch->id))->handle(app(ApplicantImportService::class));

        $batch->refresh();
        $this->assertSame('completed', $batch->status);
        $this->assertSame(2, $batch->imported_rows);
        $this->assertSame(0, $batch->skipped_rows);
        $this->assertSame(2, Applicant::query()->count());
        $this->assertNotNull($batch->report_path);
        Storage::disk('local')->assertExists($batch->report_path);
    }

    public function test_admin_mitra_import_is_scoped_and_cannot_create_or_touch_other_mitra_data(): void
    {
        $mitraA = Mitra::factory()->create();
        $mitraB = Mitra::factory()->create();
        $scheme = Scheme::factory()->create();

        $applicantA = Applicant::factory()->create([
            'nik' => '3201010101013601',
            'email' => 'mitra.a@example.test',
            'name' => 'Asesi Mitra A',
            'phone' => '081111111111',
        ]);
        $applicantB = Applicant::factory()->create([
            'nik' => '3201010101013602',
            'email' => 'mitra.b@example.test',
            'name' => 'Asesi Mitra B',
            'phone' => '082222222222',
        ]);

        Registration::factory()->create(['applicant_id' => $applicantA->id, 'mitra_id' => $mitraA->id, 'scheme_id' => $scheme->id]);
        Registration::factory()->create(['applicant_id' => $applicantB->id, 'mitra_id' => $mitraB->id, 'scheme_id' => $scheme->id]);

        $adminMitraA = $this->user(UserRole::AdminMitra, ['mitra_id' => $mitraA->id]);
        $adminMitraA->givePermissionTo('applicants.import');
        $adminLsp = $this->user(UserRole::AdminLsp);

        $csv = $this->ringkasCsv([
            $this->ringkasRow([
                'nik' => '3201010101013699',
                'name' => 'Asesi Baru Dari Mitra',
                'email' => 'baru.mitra@example.test',
                'phone' => '081234560008',
            ]),
            $this->ringkasRow([
                'nik' => '3201010101013601',
                'name' => 'Asesi Mitra A',
                'email' => 'mitra.a@example.test',
                'phone' => '083333333333',
            ]),
            $this->ringkasRow([
                'nik' => '3201010101013602',
                'name' => 'Asesi Mitra B',
                'email' => 'mitra.b@example.test',
                'phone' => '084444444444',
            ]),
        ]);

        // Mode add_only dari Mitra dipaksa menjadi update_limited.
        $preview = $this->actingAs($adminMitraA)->post(route('applicants.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('mitra.csv', $csv),
            'mode' => 'add_only',
        ]);

        $preview->assertOk()
            ->assertSee('Admin Mitra tidak dapat menambah asesi baru')
            ->assertSee('di luar lingkup mitra');

        $batch = ApplicantImportBatch::query()->firstOrFail();
        $this->assertSame('update_limited', $batch->mode);
        $this->assertSame(3, $batch->total_rows);
        $this->assertSame(1, $batch->summary['valid_rows']);
        $this->assertSame(2, $batch->summary['invalid_rows']);

        $this->actingAs($adminMitraA)
            ->post(route('applicants.import.confirm'), ['batch_token' => $batch->token])
            ->assertRedirect(route('applicants.import.index'));

        $batch->refresh();
        $this->assertSame(0, $batch->imported_rows);
        $this->assertSame(1, $batch->updated_rows);
        $this->assertSame(2, $batch->skipped_rows);

        $this->assertSame('083333333333', $applicantA->fresh()->phone);
        $this->assertSame('082222222222', $applicantB->fresh()->phone);
        $this->assertDatabaseMissing('applicants', ['nik' => '3201010101013699']);
        $this->assertSame(0, User::query()->where('email', 'baru.mitra@example.test')->count());

        // Mitra B tidak boleh melihat batch/laporan milik Mitra A.
        $adminMitraB = $this->user(UserRole::AdminMitra, ['mitra_id' => $mitraB->id]);
        $adminMitraB->givePermissionTo('applicants.import');

        $this->actingAs($adminMitraB)->get(route('applicants.import.index'))
            ->assertOk()
            ->assertDontSee('mitra.csv');

        $this->actingAs($adminMitraB)
            ->get(route('applicants.import.report', ['token' => $batch->token]))
            ->assertNotFound();

        // Admin LSP tetap dapat melihat riwayat dan laporan.
        $this->actingAs($adminLsp)->get(route('applicants.import.index'))
            ->assertOk()
            ->assertSee('mitra.csv');
    }

    /**
     * @param  list<array<string, string>>  $rows
     */
    private function ringkasCsv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ApplicantImportService::TEMPLATE_LABELS);

        foreach ($rows as $row) {
            $line = [];

            foreach (ApplicantImportService::TEMPLATE_FIELDS as $field) {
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
    private function ringkasXlsx(array $rows): string
    {
        $matrix = [];

        foreach ($rows as $row) {
            $line = [];

            foreach (ApplicantImportService::TEMPLATE_FIELDS as $field) {
                $line[] = $row[$field] ?? '';
            }

            $matrix[] = $line;
        }

        return app(TemplateWriter::class)->xlsx(ApplicantImportService::TEMPLATE_LABELS, $matrix);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function ringkasRow(array $overrides = []): array
    {
        return array_merge([
            'nik' => '3201010101010001',
            'name' => 'Asesi Ringkas',
            'birth_place' => 'Garut',
            'birth_date' => '1995-05-05',
            'gender' => 'L',
            'email' => 'asesi.ringkas@example.test',
            'phone' => '081234567890',
            'address' => 'Jl. Contoh No. 1',
            'education_level' => 'S1',
            'occupation' => 'Staf',
            'institution_name' => 'PT Contoh',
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
