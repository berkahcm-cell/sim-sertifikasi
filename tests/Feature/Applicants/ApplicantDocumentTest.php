<?php

namespace Tests\Feature\Applicants;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\TUKManagement\Models\Tuk;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicantDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_admin_uploads_document_privately_with_sanitized_name_metadata_and_audit(): void
    {
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        $applicant = Applicant::factory()->create();

        $file = UploadedFile::fake()->createWithContent('../../ktp saya.pdf', "%PDF-1.4\nisi dokumen uji");

        $this->actingAs($admin)
            ->post(route('applicants.documents.store', $applicant), [
                'type' => 'ktp',
                'file' => $file,
                'notes' => 'KTP terbaru.',
            ])
            ->assertRedirect(route('applicants.show', ['applicant' => $applicant, 'tab' => 'dokumen']))
            ->assertSessionHasNoErrors();

        $attachment = FileAttachment::query()->where('attachable_id', $applicant->id)->firstOrFail();
        $this->assertSame('ktp', $attachment->category);
        $this->assertSame('local', $attachment->disk);
        $this->assertStringStartsWith('applicants/'.$applicant->id.'/documents/', $attachment->path);
        $this->assertStringEndsWith('.pdf', $attachment->path);
        $this->assertSame('ktp saya.pdf', $attachment->original_name);
        $this->assertTrue($attachment->is_private);
        $this->assertSame($admin->id, $attachment->uploaded_by);
        $this->assertSame(1, $attachment->metadata['version']);
        $this->assertTrue($attachment->metadata['is_current']);
        $this->assertSame('pending', $attachment->metadata['verification_status']);
        $this->assertSame('KTP terbaru.', $attachment->metadata['notes']);
        Storage::disk('local')->assertExists($attachment->path);
        Storage::disk('public')->assertMissing($attachment->path);

        $log = AuditLog::query()->where('action', 'applicant.document_uploaded')->firstOrFail();
        $this->assertSame($attachment->id, $log->new_values['document_id']);
        $this->assertStringNotContainsString('isi dokumen uji', json_encode($log->new_values));
    }

    public function test_document_upload_validates_type_extension_mime_and_size(): void
    {
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        $applicant = Applicant::factory()->create();

        $this->actingAs($admin)
            ->post(route('applicants.documents.store', $applicant), [
                'type' => 'jenis_tidak_dikenal',
                'file' => UploadedFile::fake()->createWithContent('ktp.pdf', "%PDF-1.4\nisi"),
            ])
            ->assertSessionHasErrors('type');

        $this->actingAs($admin)
            ->post(route('applicants.documents.store', $applicant), [
                'type' => 'ktp',
                'file' => UploadedFile::fake()->createWithContent('evil.php', '<?php echo "x";'),
            ])
            ->assertSessionHasErrors('file');

        $this->actingAs($admin)
            ->post(route('applicants.documents.store', $applicant), [
                'type' => 'ktp',
                'file' => UploadedFile::fake()->createWithContent('skrip.html', '<script>alert(1)</script>'),
            ])
            ->assertSessionHasErrors('file');

        config()->set('sim_serti.applicant_document_max_kb', 1);

        $this->actingAs($admin)
            ->post(route('applicants.documents.store', $applicant), [
                'type' => 'ktp',
                'file' => UploadedFile::fake()->createWithContent('besar.pdf', '%PDF-'.str_repeat('x', 3000)),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, FileAttachment::query()->count());
    }

    public function test_new_upload_versions_previous_document_and_pas_foto_updates_photo_path(): void
    {
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        $applicant = Applicant::factory()->create();

        $this->actingAs($admin)->post(route('applicants.documents.store', $applicant), [
            'type' => 'ktp',
            'file' => UploadedFile::fake()->createWithContent('ktp-lama.pdf', "%PDF-1.4\nlama"),
        ])->assertSessionHasNoErrors();

        $first = FileAttachment::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->post(route('applicants.documents.store', $applicant), [
            'type' => 'ktp',
            'file' => UploadedFile::fake()->createWithContent('ktp-baru.pdf', "%PDF-1.4\nbaru"),
        ])->assertSessionHasNoErrors();

        $second = FileAttachment::query()->latest('id')->firstOrFail();
        $first->refresh();

        $this->assertNotSame($first->id, $second->id);
        $this->assertSame(1, $first->metadata['version']);
        $this->assertFalse($first->metadata['is_current']);
        $this->assertSame($second->id, $first->metadata['superseded_by']);
        $this->assertSame(2, $second->metadata['version']);
        $this->assertTrue($second->metadata['is_current']);
        Storage::disk('local')->assertExists($first->path);
        Storage::disk('local')->assertExists($second->path);

        $this->actingAs($admin)->post(route('applicants.documents.store', $applicant), [
            'type' => 'pas_foto',
            'file' => UploadedFile::fake()->createWithContent('foto.pdf', "%PDF-1.4\nfoto"),
        ])->assertSessionHasNoErrors();

        $photo = FileAttachment::query()->latest('id')->firstOrFail();
        $this->assertSame($photo->path, $applicant->fresh()->photo_path);
    }

    public function test_download_requires_authorization_checks_ownership_and_audits(): void
    {
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        $mitraA = Mitra::factory()->create();
        $mitraB = Mitra::factory()->create();
        $adminMitraForeign = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $mitraB->id]);

        $asesiUser = User::factory()->withRole(UserRole::Asesi)->create();
        $applicant = Applicant::factory()->create(['user_id' => $asesiUser->id]);
        Registration::factory()->create(['applicant_id' => $applicant->id, 'mitra_id' => $mitraA->id]);

        $otherUser = User::factory()->withRole(UserRole::Asesi)->create();
        $otherApplicant = Applicant::factory()->create(['user_id' => $otherUser->id]);

        $this->actingAs($admin)->post(route('applicants.documents.store', $applicant), [
            'type' => 'ktp',
            'file' => UploadedFile::fake()->createWithContent('ktp.pdf', "%PDF-1.4\nrahasia"),
        ])->assertSessionHasNoErrors();

        $document = FileAttachment::query()->firstOrFail();

        // Asesi pemilik mengunduh dokumen sendiri.
        $response = $this->actingAs($asesiUser)->get(route('applicant.profile.documents.download', $document->id));
        $response->assertOk();
        $this->assertSame('attachment; filename=ktp.pdf', $response->headers->get('content-disposition'));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'applicant.document_downloaded',
            'entity_id' => $applicant->id,
        ]);

        // Asesi lain tidak dapat mengunduh dokumen melalui URL dokumen.
        $this->actingAs($otherUser)
            ->get(route('applicant.profile.documents.download', $document->id))
            ->assertNotFound();
        $this->assertSame(1, AuditLog::query()->where('action', 'applicant.document_downloaded')->count());

        // Admin LSP dalam lingkup boleh mengunduh dan tercatat.
        $this->actingAs($admin)
            ->get(route('applicants.documents.download', [$applicant, $document->id]))
            ->assertOk();
        $this->assertSame(2, AuditLog::query()->where('action', 'applicant.document_downloaded')->count());

        // Admin Mitra di luar scope ditolak.
        $this->actingAs($adminMitraForeign)
            ->get(route('applicants.documents.download', [$applicant, $document->id]))
            ->assertForbidden();

        // Guest dialihkan ke login.
        auth()->logout();
        $this->get(route('applicants.documents.download', [$applicant, $document->id]))
            ->assertRedirect(route('login'));
    }

    public function test_document_management_permissions_archive_verify_and_version_visibility(): void
    {
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        $mitra = Mitra::factory()->create();
        $tuk = Tuk::factory()->create(['mitra_id' => $mitra->id]);
        $adminTuk = User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $tuk->id]);
        $applicant = Applicant::factory()->create();
        Registration::factory()->create([
            'applicant_id' => $applicant->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ]);

        $this->actingAs($admin)->post(route('applicants.documents.store', $applicant), [
            'type' => 'ijazah',
            'file' => UploadedFile::fake()->createWithContent('ijazah.pdf', "%PDF-1.4\nijazah"),
        ])->assertSessionHasNoErrors();
        $document = FileAttachment::query()->firstOrFail();

        // Admin TUK tidak punya izin mengelola dokumen.
        $this->actingAs($adminTuk)
            ->post(route('applicants.documents.store', $applicant), [
                'type' => 'ktp',
                'file' => UploadedFile::fake()->createWithContent('ktp.pdf', "%PDF-1.4\nktp"),
            ])
            ->assertForbidden();
        $this->actingAs($adminTuk)
            ->patch(route('applicants.documents.verify', [$applicant, $document->id]), [
                'verification_status' => 'verified',
            ])
            ->assertForbidden();

        // Asesi pemilik mengunggah lewat portal dan tidak dapat memverifikasi.
        $asesiUser = User::factory()->withRole(UserRole::Asesi)->create();
        $applicant->forceFill(['user_id' => $asesiUser->id])->save();

        $this->actingAs($asesiUser)
            ->post(route('applicant.profile.documents.store'), [
                'type' => 'cv',
                'file' => UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\ncv"),
            ])
            ->assertRedirect(route('applicant.profile.edit'))
            ->assertSessionHasNoErrors();

        $ownDocument = FileAttachment::query()->where('category', 'cv')->firstOrFail();
        $this->assertSame($applicant->id, $ownDocument->attachable_id);

        $this->actingAs($asesiUser)
            ->patch(route('applicants.documents.verify', [$applicant, $ownDocument->id]), [
                'verification_status' => 'verified',
            ])
            ->assertForbidden();

        $this->actingAs($asesiUser)
            ->post(route('applicant.profile.documents.archive', $ownDocument->id))
            ->assertRedirect(route('applicant.profile.edit'));
        $this->assertFalse($ownDocument->fresh()->metadata['is_current']);
        $this->assertArrayHasKey('archived_at', $ownDocument->fresh()->metadata);
        Storage::disk('local')->assertExists($ownDocument->path);

        // Admin LSP memverifikasi dokumen (versi lama tetap tersedia).
        $this->actingAs($admin)
            ->patch(route('applicants.documents.verify', [$applicant, $document->id]), [
                'verification_status' => 'verified',
                'notes' => 'Sesuai dokumen asli.',
            ])
            ->assertRedirect(route('applicants.show', ['applicant' => $applicant, 'tab' => 'dokumen']))
            ->assertSessionHasNoErrors();

        $document->refresh();
        $this->assertSame('verified', $document->metadata['verification_status']);
        $this->assertSame('Sesuai dokumen asli.', $document->metadata['verification_notes']);
        $this->assertSame($admin->id, $document->metadata['verified_by']);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'applicant.document_verified',
            'entity_id' => $applicant->id,
        ]);

        $this->actingAs($admin)
            ->post(route('applicants.documents.archive', [$applicant, $document->id]))
            ->assertRedirect();

        $this->assertFalse($document->fresh()->metadata['is_current']);
        Storage::disk('local')->assertExists($document->path);
    }
}
