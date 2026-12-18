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
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicantImportExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        Storage::fake('local');
    }

    public function test_template_and_import_access_are_permission_guarded(): void
    {
        $adminLsp = $this->user(UserRole::AdminLsp);

        $template = $this->actingAs($adminLsp)->get(route('applicants.import.template'));
        $template->assertOk();
        $this->assertStringContainsString('attachment; filename=template-impor-asesi.csv', (string) $template->headers->get('content-disposition'));
        $content = $template->streamedContent();
        $this->assertStringContainsString('nik,name,email,phone,whatsapp,gender', $content);
        $this->assertStringContainsString('education_level,program_study,graduation_year', $content);

        foreach ([
            $this->user(UserRole::AdminMitra, ['mitra_id' => Mitra::factory()->create()->id]),
            $this->user(UserRole::AdminTuk),
            $this->user(UserRole::Direktur),
            $this->user(UserRole::Asesi),
        ] as $user) {
            $this->actingAs($user)->get(route('applicants.import.index'))->assertForbidden();
            $this->actingAs($user)->get(route('applicants.import.template'))->assertForbidden();
        }

        $this->actingAs($adminLsp)->get(route('applicants.import.index'))
            ->assertOk()
            ->assertSee('Impor Data Asesi')
            ->assertSee('Unggah CSV');
    }

    public function test_preview_confirm_creates_valid_rows_audits_source_and_does_not_overwrite(): void
    {
        $admin = $this->user(UserRole::AdminLsp);
        $csv = $this->csv([
            $this->row(['nik' => '3201010101010001', 'email' => 'impor.satu@example.test', 'name' => 'Asesi Impor Satu']),
            $this->row(['nik' => '3201010101010002', 'email' => 'impor.dua@example.test', 'name' => 'Asesi Impor Dua']),
        ]);

        $preview = $this->actingAs($admin)->post(route('applicants.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('asesi.csv', $csv),
        ]);

        $preview->assertOk()->assertSee('Pratinjau Impor Data Asesi')->assertSee('Asesi Impor Satu');
        $batch = ApplicantImportBatch::query()->firstOrFail();
        $this->assertSame('preview', $batch->status);
        $this->assertSame(2, $batch->total_rows);
        $this->assertSame(0, $batch->error_rows);
        $this->assertSame($admin->id, $batch->user_id);
        Storage::disk('local')->assertExists($batch->path);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'applicant.import_previewed',
            'entity_id' => $batch->id,
        ]);

        // Operator lain tidak boleh mengonfirmasi batch milik admin pertama.
        $otherAdmin = $this->user(UserRole::AdminLsp);
        $this->actingAs($otherAdmin)
            ->post(route('applicants.import.confirm'), ['batch_token' => $batch->token])
            ->assertNotFound();
        $this->assertSame(0, Applicant::query()->count());

        $this->actingAs($admin)
            ->post(route('applicants.import.confirm'), ['batch_token' => $batch->token])
            ->assertRedirect(route('applicants.import.index'))
            ->assertSessionHasNoErrors();

        $batch->refresh();
        $this->assertSame('completed', $batch->status);
        $this->assertSame(2, $batch->imported_rows);
        $this->assertSame(0, $batch->skipped_rows);
        $first = Applicant::query()->where('nik', '3201010101010001')->firstOrFail();
        $this->assertSame('Asesi Impor Satu', $first->name);
        $this->assertSame('S1', $first->education_level);
        $this->assertSame('Analis Sistem', $first->program_study);
        $this->assertSame('bekerja', $first->employment_status);
        $this->assertSame('WNI', $first->citizenship);
        $this->assertSame('impor.satu@example.test', $first->email);
        $this->assertStringStartsWith('ASE-KMS-', $first->applicant_number);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'applicant.imported',
            'entity_id' => $first->id,
        ]);
        $importLog = AuditLog::query()->where('action', 'applicant.imported')->where('entity_id', $first->id)->firstOrFail();
        $this->assertSame('csv_import', $importLog->new_values['source']);
        $this->assertSame($batch->token, $importLog->new_values['batch_token']);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'applicant.import_confirmed',
            'entity_id' => $batch->id,
        ]);
        $confirmLog = AuditLog::query()->where('action', 'applicant.import_confirmed')->firstOrFail();
        $this->assertSame(2, $confirmLog->new_values['imported_rows']);

        // Konfirmasi ulang tidak membuat duplikat dan tidak menimpa data.
        $this->actingAs($admin)
            ->post(route('applicants.import.confirm'), ['batch_token' => $batch->token])
            ->assertRedirect(route('applicants.import.index'));
        $this->assertSame(2, Applicant::query()->count());
    }

    public function test_preview_detects_invalid_rows_duplicates_and_confirm_skips_them_without_overwrite(): void
    {
        $admin = $this->user(UserRole::AdminLsp);
        $existing = Applicant::factory()->create([
            'nik' => '3201010101010099',
            'email' => 'existing@example.test',
            'name' => 'Asesi Lama',
        ]);

        $csv = $this->csv([
            $this->row(['nik' => '3201010101010099', 'email' => 'baru@example.test', 'name' => 'Coba Timpa']),
            $this->row(['nik' => '12345', 'email' => 'bukan-email', 'phone' => 'abc', 'birth_date' => now()->addDay()->toDateString(), 'education_level' => 'XYZ', 'employment_status' => 'XYZ']),
            $this->row(['nik' => '3201010101010002', 'email' => 'valid@example.test', 'name' => 'Asesi Valid']),
            $this->row(['nik' => '3201010101010002', 'email' => 'valid@example.test', 'name' => 'Duplikat Dalam Berkas']),
        ]);

        $this->actingAs($admin)->post(route('applicants.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('campuran.csv', $csv),
        ])
            ->assertOk()
            ->assertSee('NIK sudah terdaftar di database')
            ->assertSee('NIK harus 16 digit angka')
            ->assertSee('NIK duplikat di dalam berkas')
            ->assertSee('Email duplikat di dalam berkas');

        $batch = ApplicantImportBatch::query()->firstOrFail();
        $this->assertSame('preview', $batch->status);
        $this->assertSame(4, $batch->total_rows);
        $this->assertSame(3, $batch->error_rows);
        $this->assertSame(1, $batch->summary['valid_rows']);

        $this->actingAs($admin)
            ->post(route('applicants.import.confirm'), ['batch_token' => $batch->token])
            ->assertRedirect(route('applicants.import.index'));

        $batch->refresh();
        $this->assertSame(1, $batch->imported_rows);
        $this->assertSame(3, $batch->skipped_rows);
        $this->assertSame('Asesi Lama', $existing->fresh()->name);
        $this->assertSame('existing@example.test', $existing->fresh()->email);
        $this->assertSame(2, Applicant::query()->count());
        $this->assertDatabaseHas('applicants', [
            'nik' => '3201010101010002',
            'name' => 'Asesi Valid',
        ]);
        $this->assertDatabaseMissing('applicants', ['name' => 'Coba Timpa']);
        $this->assertDatabaseMissing('applicants', ['name' => 'Duplikat Dalam Berkas']);
    }

    public function test_large_import_is_queued_and_processed_by_job(): void
    {
        $admin = $this->user(UserRole::AdminLsp);
        config()->set('sim_serti.applicant_import_queue_threshold', 1);

        $csv = $this->csv([
            $this->row(['nik' => '3201010101010011', 'email' => 'antrean.satu@example.test', 'name' => 'Asesi Antrean Satu']),
            $this->row(['nik' => '3201010101010012', 'email' => 'antrean.dua@example.test', 'name' => 'Asesi Antrean Dua']),
        ]);

        $this->actingAs($admin)->post(route('applicants.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('besar.csv', $csv),
        ])->assertOk();

        $batch = ApplicantImportBatch::query()->firstOrFail();

        Queue::fake();

        $this->actingAs($admin)
            ->post(route('applicants.import.confirm'), ['batch_token' => $batch->token])
            ->assertRedirect(route('applicants.import.index'));

        $this->assertSame('queued', $batch->fresh()->status);
        $this->assertSame(0, Applicant::query()->count());
        Queue::assertPushed(ProcessApplicantImportJob::class, fn (ProcessApplicantImportJob $job): bool => $job->batchId === $batch->id);

        $job = new ProcessApplicantImportJob($batch->id);
        $job->handle(app(ApplicantImportService::class));

        $batch->refresh();
        $this->assertSame('completed', $batch->status);
        $this->assertSame(2, $batch->imported_rows);
        $this->assertSame(0, $batch->skipped_rows);
        $this->assertSame(2, Applicant::query()->count());
    }

    public function test_export_masks_nik_sanitizes_formula_cells_and_enforces_permission_and_scope(): void
    {
        $adminLsp = $this->user(UserRole::AdminLsp);
        $direktur = $this->user(UserRole::Direktur);
        $adminTuk = $this->user(UserRole::AdminTuk);
        $asesi = $this->user(UserRole::Asesi);

        $mitraA = Mitra::factory()->create(['name' => 'Mitra Ekspor A']);
        $mitraB = Mitra::factory()->create(['name' => 'Mitra Ekspor B']);
        $adminMitra = $this->user(UserRole::AdminMitra, ['mitra_id' => $mitraA->id]);

        $a1 = Applicant::factory()->create([
            'name' => '=HYPERLINK("x")',
            'nik' => '3201010101010001',
            'email' => 'ekspor.a1@example.test',
            'education_level' => 'S1',
        ]);
        $a2 = Applicant::factory()->create([
            'name' => 'Asesi Ekspor A2',
            'nik' => '3201010101010002',
            'email' => 'ekspor.a2@example.test',
            'education_level' => 'D3',
        ]);
        $b1 = Applicant::factory()->create([
            'name' => 'Asesi Ekspor B1',
            'nik' => '3201010101010003',
            'email' => 'ekspor.b1@example.test',
        ]);

        Registration::factory()->create(['applicant_id' => $a1->id, 'mitra_id' => $mitraA->id]);
        Registration::factory()->create(['applicant_id' => $a2->id, 'mitra_id' => $mitraA->id]);
        Registration::factory()->create(['applicant_id' => $b1->id, 'mitra_id' => $mitraB->id]);

        $response = $this->actingAs($adminLsp)->get(route('applicants.export', [
            'education_level' => 'S1',
        ]));
        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('Nomor Asesi', $content);
        $this->assertStringContainsString('NIK (Disamarkan)', $content);
        $this->assertStringContainsString("'=HYPERLINK", $content);
        $this->assertStringNotContainsString('Asesi Ekspor A2', $content);
        $this->assertStringNotContainsString('Asesi Ekspor B1', $content);
        $this->assertStringNotContainsString('3201010101010001', $content);

        // Memeriksa bahwa konten penuh tidak memuat NIK mentah dan sel formula diamankan.
        $response = $this->actingAs($adminLsp)->get(route('applicants.export'));
        $all = $response->streamedContent();
        $this->assertStringContainsString('************0001', $all);
        $this->assertStringContainsString('************0002', $all);
        $this->assertStringContainsString('************0003', $all);
        $this->assertStringNotContainsString('3201010101010001', $all);
        $this->assertStringNotContainsString('3201010101010002', $all);
        $this->assertStringNotContainsString('3201010101010003', $all);
        $this->assertStringContainsString("'=HYPERLINK", $all);

        $log = AuditLog::query()->where('action', 'applicant.exported')->latest('id')->firstOrFail();
        $this->assertSame($adminLsp->id, $log->user_id);
        $this->assertSame(3, $log->new_values['count']);
        $this->assertTrue($log->new_values['nik_masked']);
        $this->assertStringNotContainsString('3201010101010001', json_encode($log->new_values));

        // Ekspor kosong tetap tercatat.
        $this->actingAs($adminLsp)->get(route('applicants.export', ['search' => 'tidak-ada-yang-cocok']))
            ->assertOk()
            ->streamedContent();
        $emptyLog = AuditLog::query()->where('action', 'applicant.exported')->latest('id')->firstOrFail();
        $this->assertSame(0, $emptyLog->new_values['count']);

        // Admin Mitra hanya mengekspor asesi dalam lingkup mitranya.
        $mitraResponse = $this->actingAs($adminMitra)->get(route('applicants.export'));
        $mitraResponse->assertOk();
        $mitraContent = $mitraResponse->streamedContent();
        $this->assertStringContainsString('Asesi Ekspor A2', $mitraContent);
        $this->assertStringContainsString('************0001', $mitraContent);
        $this->assertStringNotContainsString('Asesi Ekspor B1', $mitraContent);
        $this->assertStringNotContainsString('3201010101010001', $mitraContent);

        // Direktur boleh mengekspor seluruh data.
        $this->actingAs($direktur)->get(route('applicants.export'))->assertOk()->streamedContent();

        // Admin TUK dan Asesi tidak memiliki izin ekspor.
        $this->actingAs($adminTuk)->get(route('applicants.export'))->assertForbidden();
        $this->actingAs($asesi)->get(route('applicants.export'))->assertForbidden();
    }

    /**
     * @param  list<array<string, string>>  $rows
     */
    private function csv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ApplicantImportService::HEADERS);

        foreach ($rows as $row) {
            $line = [];

            foreach (ApplicantImportService::HEADERS as $header) {
                $line[] = $row[$header] ?? '';
            }

            fputcsv($handle, $line);
        }

        rewind($handle);
        $content = (string) stream_get_contents($handle);
        fclose($handle);

        return $content;
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function row(array $overrides = []): array
    {
        return array_merge([
            'nik' => '3201010101010001',
            'name' => 'Asesi Impor',
            'email' => 'asesi.impor@example.test',
            'phone' => '081234567890',
            'whatsapp' => '081298765432',
            'gender' => 'L',
            'birth_place' => 'Garut',
            'birth_date' => '1995-05-05',
            'citizenship' => 'WNI',
            'religion' => 'Islam',
            'marital_status' => 'belum_kawin',
            'address' => 'Jl. Impor No. 1',
            'province' => 'Jawa Barat',
            'city' => 'Garut',
            'district' => 'Tarogong',
            'village' => 'Sukakarya',
            'postal_code' => '44151',
            'education_level' => 'S1',
            'program_study' => 'Analis Sistem',
            'graduation_year' => '2018',
            'diploma_number' => 'IJZ-IMPOR-001',
            'occupation' => 'Analis',
            'employment_status' => 'bekerja',
            'employment_field' => 'Teknologi Informasi',
            'institution_name' => 'PT Contoh Impor',
            'company_address' => 'Jl. Perusahaan No. 1',
            'position' => 'Staf',
            'work_experience' => '3 tahun',
            'notes' => 'Catatan impor.',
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
