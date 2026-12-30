<?php

namespace Tests\Feature\PhysicalCertificationAdministration;

use App\Enums\ScheduleStatus;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentRecord;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentTemplate;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentVersion;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalReportPackage;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalChecklistService;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalDocumentNumberService;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalDocumentWorkflowService;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalSourceDataService;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentStatus;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentType;
use App\Modules\PhysicalCertificationAdministration\Support\PackageType;
use App\Models\AuditLog;
use App\Models\FileAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;

class PhysicalAdminWorkflowTest extends PhysicalAdminTestCase
{
    public function test_allowed_and_denied_roles_with_tuk_scope(): void
    {
        foreach ([$this->superadmin, $this->adminLsp, $this->adminTuk] as $user) {
            $this->actingAs($user)->get(route('admin.physical-admin.dashboard'))->assertOk();
            $this->actingAs($user)->get(route('admin.physical-admin.activities.index'))->assertOk();
        }

        foreach ([$this->direktur, $this->adminMitra, $this->asesor1User, $this->asesiUser] as $user) {
            $this->actingAs($user)->get(route('admin.physical-admin.dashboard'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.physical-admin.activities.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.physical-admin.documents.keputusan-pelaksanaan.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.physical-admin.packages.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.physical-admin.templates.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.physical-admin.numbering.index'))->assertForbidden();
        }

        // Admin TUK hanya melihat kegiatan TUK sendiri.
        $this->actingAs($this->adminTuk)->get(route('admin.physical-admin.activities.show', $this->schedule1->id))->assertOk();
        $this->actingAs($this->adminTuk)->get(route('admin.physical-admin.activities.show', $this->schedule2->id))->assertNotFound();

        // Dokumen schedule2 (TUK lain) tidak dapat diakses/dibuat admin TUK.
        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.documents.create', $this->schedule2->id), [
            'document_type' => DocumentType::KeputusanPelaksanaan->value,
        ])->assertRedirect();
        $otherDoc = PhysicalDocumentRecord::query()->where('assessment_schedule_id', $this->schedule2->id)->firstOrFail();

        $this->actingAs($this->adminTuk)->get(route('admin.physical-admin.documents.show', $otherDoc->id))->assertNotFound();
        $this->actingAs($this->adminTuk)->post(route('admin.physical-admin.documents.create', $this->schedule2->id), [
            'document_type' => DocumentType::DaftarHadirAsesi->value,
        ])->assertNotFound();

        // Admin TUK boleh membuat draft & mengajukan di TUK sendiri, tetapi tidak boleh menyetujui/memfinalisasi.
        $this->actingAs($this->adminTuk)->post(route('admin.physical-admin.documents.create', $this->schedule1->id), [
            'document_type' => DocumentType::KeputusanPelaksanaan->value,
        ])->assertRedirect();
        $ownDoc = PhysicalDocumentRecord::query()->where('assessment_schedule_id', $this->schedule1->id)->firstOrFail();
        $this->assertSame($this->tuk1->id, (int) $ownDoc->tuk_id);

        $this->actingAs($this->adminTuk)->post(route('admin.physical-admin.documents.submit', $ownDoc->id))->assertRedirect();
        $this->assertSame(DocumentStatus::UnderReview->value, $ownDoc->refresh()->status);
        $this->actingAs($this->adminTuk)->post(route('admin.physical-admin.documents.approve', $ownDoc->id))->assertForbidden();
        $this->actingAs($this->adminTuk)->post(route('admin.physical-admin.documents.revision', $ownDoc->id), ['reason' => 'Perlu koreksi data'])->assertForbidden();
        $this->actingAs($this->adminTuk)->post(route('admin.physical-admin.documents.finalize', $ownDoc->id))->assertForbidden();
        $this->actingAs($this->adminTuk)->post(route('admin.physical-admin.documents.cancel', $ownDoc->id), ['reason' => 'Dibatalkan pengguna'])->assertForbidden();
    }

    public function test_document_workflow_for_all_types_with_immutability_correction_and_numbering(): void
    {
        // BA Pelaksanaan tidak boleh difinalisasi sebelum jadwal selesai dan data pelaksanaan terverifikasi.
        $baDraft = $this->createDraft(DocumentType::BeritaAcaraPelaksanaan);
        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.documents.submit', $baDraft->id))->assertRedirect();
        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.documents.approve', $baDraft->id))->assertRedirect();
        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.documents.finalize', $baDraft->id))
            ->assertSessionHasErrors('finalization');
        $this->assertSame(DocumentStatus::Approved->value, $baDraft->refresh()->status);
        $this->assertStringContainsString('belum menyatakan asesmen telah dilaksanakan', (string) $baDraft->content['statement']);

        $this->schedule1->forceFill(['status' => ScheduleStatus::Completed])->save();

        $tukDoc = null;
        foreach (DocumentType::cases() as $type) {
            if ($type === DocumentType::BeritaAcaraPelaksanaan) {
                $record = $baDraft;
            } else {
                $record = $this->createDraft($type);
                $this->assertSame(DocumentStatus::Draft->value, $record->status);
                $this->assertSame($this->tuk1->id, (int) $record->tuk_id);
                $this->assertSame($type->label(), $record->content['document_title']);
                $this->assertSame(config('sim_serti.physical_admin.internal_label'), $record->content['internal_label']);
                $this->actingAs($this->superadmin)->post(route('admin.physical-admin.documents.submit', $record->id))->assertRedirect();
                $this->actingAs($this->superadmin)->post(route('admin.physical-admin.documents.approve', $record->id))->assertRedirect();
            }

            $this->actingAs($this->superadmin)->post(route('admin.physical-admin.documents.finalize', $record->id))
                ->assertSessionHasNoErrors();
            $record->refresh();
            $this->assertSame(DocumentStatus::Final->value, $record->status, 'Gagal finalisasi tipe '.$type->value);
            $this->assertNotEmpty($record->document_number);
            $this->assertNotNull($record->finalized_at);
            if ($type === DocumentType::SuratKeteranganTuk) {
                $tukDoc = $record;
                $this->assertSame('Surat Keterangan Penggunaan Tempat Uji Kompetensi untuk Kegiatan Sertifikasi', $record->title);
                $this->assertStringContainsString('bukan lisensi atau pengakuan resmi BNSP', (string) $record->content['statement']);
                $this->assertGreaterThanOrEqual(2, $record->signatories()->count());
            }
        }
        $this->assertNotNull($tukDoc);

        // Dokumen final immutable: perubahan langsung ditolak model.
        $final = PhysicalDocumentRecord::query()->where('document_type', DocumentType::KeputusanPelaksanaan->value)->firstOrFail();
        $oldNumber = $final->document_number;
        $oldHash = $final->snapshot_hash;
        try {
            $final->content = [...$final->content, 'notes' => 'Diubah langsung'];
            $final->save();
            $this->fail('Perubahan langsung dokumen final seharusnya ditolak.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('tidak dapat diubah', $exception->getMessage());
        }
        try {
            $final->delete();
            $this->fail('Penghapusan dokumen final seharusnya ditolak.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('tidak dapat dihapus', $exception->getMessage());
        }
        $this->assertSame($oldHash, $final->refresh()->snapshot_hash);

        // Koreksi berversi: versi lama disimpan, nomor tetap, status kembali draft.
        $this->actingAs($this->adminLsp)->post(route('admin.physical-admin.documents.correct', $final->id), [
            'reason' => 'Perbaikan redaksional nomor surat',
        ])->assertSessionHasNoErrors();
        $final->refresh();
        $this->assertSame(2, $final->version);
        $this->assertSame(DocumentStatus::Draft->value, $final->status);
        $this->assertSame($oldNumber, $final->document_number);
        $version = PhysicalDocumentVersion::query()->where('physical_document_record_id', $final->id)->where('version', 1)->firstOrFail();
        $this->assertSame($oldHash, $version->snapshot_hash);
        $this->assertSame($oldNumber, $version->document_number);
        $this->assertDatabaseHas('audit_logs', ['action' => 'physical_admin.document_corrected']);

        // Finalisasi ulang mempertahankan nomor yang sama.
        $this->actingAs($this->adminLsp)->post(route('admin.physical-admin.documents.submit', $final->id))->assertRedirect();
        $this->actingAs($this->adminLsp)->post(route('admin.physical-admin.documents.approve', $final->id))->assertRedirect();
        $this->actingAs($this->adminLsp)->post(route('admin.physical-admin.documents.finalize', $final->id))->assertSessionHasNoErrors();
        $this->assertSame($oldNumber, $final->refresh()->document_number);
        $this->assertSame(DocumentStatus::Final->value, $final->status);

        // Penomoran unik, berurutan, dan nomor batal tidak dipakai ulang.
        $numbers = app(PhysicalDocumentNumberService::class);
        $first = $numbers->generate('laporan_kegiatan', $this->superadmin, '2026');
        $second = $numbers->generate('laporan_kegiatan', $this->superadmin, '2026');
        $this->assertNotSame($first, $second);
        $this->assertStringContainsString('LPK', $first);

        $cancelled = $this->createDraft(DocumentType::DaftarHadirPenyelenggara, $this->schedule2);
        $cancelledNumber = $numbers->generate('daftar_hadir_penyelenggara', $this->superadmin, '2026');
        $cancelled->forceFill(['document_number' => $cancelledNumber])->save();
        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.documents.cancel', $cancelled->id), [
            'reason' => 'Kegiatan dijadwalkan ulang',
        ])->assertRedirect();
        $cancelled->refresh();
        $this->assertSame(DocumentStatus::Cancelled->value, $cancelled->status);
        $this->assertSame($cancelledNumber, $cancelled->document_number);
        $next = $numbers->generate('daftar_hadir_penyelenggara', $this->superadmin, '2026');
        $this->assertNotSame($cancelledNumber, $next);

        // Validasi format penomoran.
        try {
            $numbers->configure('laporan_kegiatan', '2026', [
                'prefix' => 'LPK',
                'format' => '{prefix}/{year}',
                'sequence' => 1,
                'sequence_length' => 5,
                'organization_code' => 'KOM',
            ], $this->superadmin);
            $this->fail('Format tanpa token {sequence} seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('format', $exception->errors());
        }

        // Jadwal dibatalkan memblokir seluruh finalisasi.
        $this->schedule2->forceFill(['status' => ScheduleStatus::Cancelled])->save();
        $draft2 = $this->createDraft(DocumentType::DaftarHadirAsesi, $this->schedule2);
        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.documents.submit', $draft2->id))->assertRedirect();
        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.documents.approve', $draft2->id))->assertRedirect();
        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.documents.finalize', $draft2->id))
            ->assertSessionHasErrors('finalization');
    }

    public function test_source_data_integrity_and_snapshot_stability(): void
    {
        $source = app(PhysicalSourceDataService::class);
        $data = $source->source($this->schedule1);

        $this->assertSame(1, count($data['participants']));
        $this->assertSame('Asesi Satu', $data['participants'][0]['name']);
        $this->assertSame(1, count($data['assessors']));
        $this->assertSame('Asesor Satu', $data['assessors'][0]['name']);
        $this->assertSame(1, count($data['results']));
        $this->assertSame('reviewed', $data['results'][0]['result_status']);
        $this->assertSame('competent', $data['results'][0]['recommendation']);
        $this->assertSame(1, count($data['completed_results']));

        // Rekap keputusan memisahkan versi lama, keputusan final berlaku, dan sertifikat.
        $this->assertSame(2, count($data['decisions']));
        $this->assertSame(1, count($data['final_decisions']));
        $this->assertSame($this->decision1->id, $data['final_decisions'][0]['id']);
        $this->assertSame($this->decision1->decision_number, $data['final_decisions'][0]['decision_number']);
        $this->assertSame('KEP-000', collect($data['decisions'])->firstWhere('is_counted_final', false)['decision_number']);
        $this->assertSame('CERT-001', $data['final_decisions'][0]['certificate']['certificate_number']);
        $this->assertSame(1, count($data['certificates']));

        // Assesor dengan penugasan dibatalkan tidak masuk surat tugas.
        $data2 = $source->source($this->schedule2);
        $this->assertSame(0, count($data2['assessors']));

        // Rekap hasil tidak menghitung K/BK dari persentase.
        $content = $source->contentFor(DocumentType::RekapHasilAsesmen, $this->schedule1);
        $this->assertStringContainsString('tidak dihitung dari persentase', (string) $content['statement']);
        $this->assertArrayNotHasKey('percentage', $content['results'][0]);
        $this->assertSame('competent', $content['completed_results'][0]['recommendation']);

        // Snapshot final stabil meskipun master data berubah.
        $this->schedule1->forceFill(['status' => ScheduleStatus::Completed])->save();
        $record = $this->finalizeDocument(DocumentType::KeputusanPelaksanaan);
        $snapshot = $record->content;
        $hash = $record->snapshot_hash;

        $this->schedule1->forceFill(['title' => 'Judul Baru Setelah Final'])->save();
        $this->result1->forceFill(['assessor_recommendation' => \App\Enums\AssessorRecommendationStatus::NotYetCompetent])->save();

        $record->refresh();
        $this->assertSame($snapshot, $record->content);
        $this->assertSame($hash, $record->snapshot_hash);
        $this->assertSame('Jadwal Alfa', $record->content['activity']['title']);

        // Draft final tidak dapat disegarkan.
        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.documents.refresh', $record->id))
            ->assertSessionHasErrors('status');
        $this->assertSame($hash, $record->refresh()->snapshot_hash);
    }

    public function test_package_workflow_excludes_drafts_and_stores_private_files(): void
    {
        Storage::fake('local');
        $this->schedule1->forceFill(['status' => ScheduleStatus::Completed])->save();

        // Satu dokumen draft saja: paket belum lengkap dan draft dikecualikan.
        $draft = $this->createDraft(DocumentType::KeputusanPelaksanaan);
        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.packages.store'), [
            'assessment_schedule_id' => $this->schedule1->id,
            'package_type' => PackageType::AdministrasiKegiatan->value,
            'title' => 'Paket Uji Administrasi',
        ])->assertRedirect();

        $package = PhysicalReportPackage::query()->latest('id')->firstOrFail();
        $this->assertSame('draft', $package->status);
        $this->assertNotEmpty($package->warnings);
        $draftItem = $package->items()->where('physical_document_record_id', $draft->id)->firstOrFail();
        $this->assertFalse($draftItem->include);
        $this->assertNull($draftItem->snapshot);
        $this->assertStringContainsString('belum final', (string) $draftItem->warning);

        // Finalisasi paket gagal karena dokumen wajib belum final.
        $this->actingAs($this->adminLsp)->post(route('admin.physical-admin.packages.finalize', $package->id))
            ->assertSessionHasErrors('package');
        $this->assertSame('draft', $package->refresh()->status);

        // Finalkan seluruh dokumen wajib paket administrasi kegiatan.
        foreach (PackageType::AdministrasiKegiatan->requiredDocuments() as $definition) {
            if (! $definition['required']) {
                continue;
            }
            $existing = PhysicalDocumentRecord::query()
                ->where('assessment_schedule_id', $this->schedule1->id)
                ->where('document_type', $definition['type']->value)
                ->first();
            if ($existing && $existing->isFinal()) {
                continue;
            }
            if ($existing) {
                $this->actingAs($this->superadmin)->post(route('admin.physical-admin.documents.submit', $existing->id))->assertRedirect();
                $this->actingAs($this->superadmin)->post(route('admin.physical-admin.documents.approve', $existing->id))->assertRedirect();
                $this->actingAs($this->superadmin)->post(route('admin.physical-admin.documents.finalize', $existing->id))->assertSessionHasNoErrors();
            } else {
                $this->finalizeDocument($definition['type']);
            }
        }

        // Susun ulang: semua dokumen wajib final disertakan, tanpa peringatan.
        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.packages.refresh', $package->id))->assertRedirect();
        $package->refresh();
        $this->assertSame([], $package->warnings);
        $included = $package->items()->where('include', true)->get();
        $this->assertGreaterThanOrEqual(6, $included->count());
        foreach ($included as $item) {
            $this->assertNotNull($item->snapshot);
            $this->assertContains($item->document_status, DocumentStatus::finalValues());
        }

        // Finalisasi paket: nomor, PDF gabungan privat, dan snapshot tersimpan.
        $this->actingAs($this->adminLsp)->post(route('admin.physical-admin.packages.finalize', $package->id))
            ->assertSessionHasNoErrors();
        $package->refresh();
        $this->assertSame('final', $package->status);
        $this->assertNotEmpty($package->package_number);
        $this->assertStringStartsWith('physical-documents/packages/'.$this->schedule1->id.'/', (string) $package->file_path);
        Storage::disk('local')->assertExists($package->file_path);
        $binary = Storage::disk('local')->get($package->file_path);
        $this->assertStringStartsWith('%PDF', (string) $binary);
        $this->assertSame(hash('sha256', (string) $binary), $package->checksum);
        $this->assertNotEmpty($package->snapshot['items']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'physical_admin.package_finalized']);

        // Unduh paket final; paket final tidak dapat diubah.
        $download = $this->actingAs($this->adminTuk)->get(route('admin.physical-admin.packages.download', $package->id));
        $download->assertOk();
        $download->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $download->streamedContent());

        $this->actingAs($this->superadmin)->put(route('admin.physical-admin.packages.update', $package->id), [
            'items' => [$included->first()->id => ['include' => true]],
        ])->assertForbidden();
        $this->actingAs($this->adminLsp)->post(route('admin.physical-admin.packages.finalize', $package->id))
            ->assertSessionHasErrors('package');

        $this->actingAs($this->adminLsp)->post(route('admin.physical-admin.packages.archive', $package->id))->assertRedirect();
        $this->assertSame('archived', $package->refresh()->status);

        // Pratinjau HTML paket dapat dibuka.
        $this->actingAs($this->superadmin)->get(route('admin.physical-admin.packages.preview', $package->id))
            ->assertOk()
            ->assertSee('Paket Laporan Fisik')
            ->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');

        // File dokumentasi privat: TUK lain / admin TUK tidak dapat mengunduh dokumen TUK lain.
        Storage::disk('local')->put('physical-documents/documentation/'.$this->schedule2->id.'/foto.pdf', '%PDF-1.4 test');
        $attachment = FileAttachment::query()->create([
            'attachable_type' => (new \App\Modules\Scheduling\Models\AssessmentSchedule)->getMorphClass(),
            'attachable_id' => $this->schedule2->id,
            'category' => 'dokumentasi_kegiatan',
            'disk' => 'local',
            'path' => 'physical-documents/documentation/'.$this->schedule2->id.'/foto.pdf',
            'original_name' => 'foto.pdf',
            'mime_type' => 'application/pdf',
            'size' => 13,
            'checksum' => hash('sha256', '%PDF-1.4 test'),
            'is_private' => true,
            'uploaded_by' => $this->superadmin->id,
            'metadata' => ['title' => 'Foto uji'],
        ]);
        $this->actingAs($this->adminTuk)->get(route('admin.physical-admin.documentation.download', $attachment->id))->assertNotFound();
        $this->actingAs($this->direktur)->get(route('admin.physical-admin.documentation.download', $attachment->id))->assertForbidden();
        $this->actingAs($this->superadmin)->get(route('admin.physical-admin.documentation.download', $attachment->id))->assertOk();
    }

    public function test_templates_checklists_dashboard_and_printing(): void
    {
        Storage::fake('local');

        // Template internal bawaan hasil migrasi.
        $defaults = PhysicalDocumentTemplate::query()->where('kind', 'internal_lsp')->get();
        $this->assertGreaterThanOrEqual(11, $defaults->count());
        $this->assertTrue($defaults->every(fn (PhysicalDocumentTemplate $t) => ! $t->is_locked && ! $t->isOfficial()));

        // Template resmi BNSP wajib referensi sumber dan terkunci.
        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.templates.store'), [
            'category' => 'official_bnsp',
            'name' => 'Template Resmi Uji',
            'code' => 'BNSP-UJI-01',
            'version' => '1.0',
            'kind' => 'official_bnsp',
            'is_active' => 1,
        ])->assertSessionHasErrors('source_reference');

        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.templates.store'), [
            'category' => 'official_bnsp',
            'name' => 'Template Resmi Uji',
            'code' => 'BNSP-UJI-01',
            'version' => '1.0',
            'kind' => 'official_bnsp',
            'source_reference' => 'Referensi uji eksternal (bukan data produksi)',
            'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $official = PhysicalDocumentTemplate::query()->where('code', 'BNSP-UJI-01')->firstOrFail();
        $this->assertTrue($official->is_locked);
        $this->assertTrue($official->isOfficial());
        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.templates.update', $official->id), [
            'category' => 'official_bnsp',
            'name' => 'Diubah',
            'code' => 'BNSP-UJI-01',
            'version' => '1.0',
            'kind' => 'official_bnsp',
            'source_reference' => 'Referensi uji',
        ])->assertForbidden();
        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.templates.review', $official->id))->assertForbidden();

        // Template internal dengan file privat; hanya LSP-wide yang dapat mengunduh.
        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.templates.store'), [
            'category' => 'letter',
            'name' => 'Template Surat Internal Uji',
            'code' => 'INT-UJI-01',
            'document_type' => DocumentType::SuratTugasAsesor->value,
            'version' => '1.0',
            'kind' => 'internal_lsp',
            'effective_date' => now()->toDateString(),
            'is_active' => 1,
            'file' => UploadedFile::fake()->createWithContent('template.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"),
        ])->assertSessionHasNoErrors();
        $internal = PhysicalDocumentTemplate::query()->where('code', 'INT-UJI-01')->firstOrFail();
        $this->assertNotNull($internal->file_path);
        $this->assertStringStartsWith('physical-documents/templates/', $internal->file_path);
        Storage::disk('local')->assertExists($internal->file_path);
        $this->assertNotEmpty($internal->change_history);

        $this->actingAs($this->superadmin)->get(route('admin.physical-admin.templates.download', $internal->id))->assertOk();
        $this->actingAs($this->adminTuk)->get(route('admin.physical-admin.templates.download', $internal->id))->assertForbidden();

        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.templates.update', $internal->id), [
            'category' => 'letter',
            'name' => 'Template Surat Internal Uji Revisi',
            'code' => 'INT-UJI-01',
            'document_type' => DocumentType::SuratTugasAsesor->value,
            'version' => '1.1',
            'kind' => 'internal_lsp',
            'change_note' => 'Penyesuaian kop surat',
            'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $internal->refresh();
        $this->assertSame('1.1', $internal->version);
        $this->assertCount(2, $internal->change_history);

        $this->actingAs($this->superadmin)->post(route('admin.physical-admin.templates.review', $internal->id))->assertRedirect();
        $this->assertNotNull($internal->refresh()->approved_at);

        // Checklist: konfigurasi per skema dan finalisasi hanya setelah butir wajib selesai.
        config(['sim_serti.physical_admin.checklist_overrides' => [
            'scheme_'.$this->scheme1->id => ['Surat keterangan penggunaan TUK' => true],
        ]]);
        $this->actingAs($this->adminTuk)->post(route('admin.physical-admin.checklists.ensure', $this->schedule1->id))->assertRedirect();
        $checklist = \App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentChecklist::query()
            ->where('assessment_schedule_id', $this->schedule1->id)->firstOrFail();
        $this->assertCount(12, $checklist->items);
        $this->assertSame(['before', 'during', 'after'], $checklist->items->pluck('category')->unique()->values()->all());
        $sktItem = $checklist->items->firstWhere('label', 'Surat keterangan penggunaan TUK');
        $this->assertTrue($sktItem->is_required);

        $this->actingAs($this->adminTuk)->post(route('admin.physical-admin.checklists.finalize', $checklist->id))
            ->assertSessionHasErrors('checklist');
        $this->assertSame('draft', $checklist->refresh()->status);

        $itemsPayload = [];
        foreach ($checklist->items as $item) {
            $itemsPayload[$item->id] = [
                'is_completed' => 1,
                'is_required' => $item->is_required ? 1 : 0,
                'notes' => $item->is_required ? 'Sudah diperiksa' : null,
            ];
        }
        $itemsPayload['new'] = ['label' => 'Butir tambahan uji', 'category' => 'after', 'is_required' => 0];
        $this->actingAs($this->adminTuk)->put(route('admin.physical-admin.checklists.update', $checklist->id), [
            'items' => $itemsPayload,
            'new_item' => ['label' => 'Butir tambahan uji', 'category' => 'after', 'is_required' => 0],
        ])->assertSessionHasNoErrors();
        $checklist->refresh()->load('items');
        $this->assertCount(13, $checklist->items);
        $this->assertTrue($checklist->isComplete());

        $this->actingAs($this->adminTuk)->post(route('admin.physical-admin.checklists.finalize', $checklist->id))->assertSessionHasNoErrors();
        $this->assertSame('final', $checklist->refresh()->status);
        try {
            app(PhysicalChecklistService::class)->updateItems($checklist, [], $this->adminTuk);
            $this->fail('Checklist final seharusnya tidak dapat diubah.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('checklist', $exception->errors());
        }

        // Dashboard: scoping TUK dan filter skema.
        $this->schedule1->forceFill(['status' => ScheduleStatus::Completed])->save();
        $record = $this->finalizeDocument(DocumentType::DaftarHadirAsesi);

        $dashboard = $this->actingAs($this->superadmin)->get(route('admin.physical-admin.dashboard'));
        $dashboard->assertOk();
        $data = $dashboard->viewData('data');
        $stats = collect($data['stats'])->pluck('value', 'key');
        $this->assertSame(2, $stats['activities_total']);
        $this->assertSame(1, $stats['completed']);
        $this->assertSame(1, $stats['docs_final']);

        $tukDashboard = $this->actingAs($this->adminTuk)->get(route('admin.physical-admin.dashboard', ['tuk_id' => $this->tuk2->id]));
        $tukDashboard->assertOk();
        $tukData = $tukDashboard->viewData('data');
        $tukStats = collect($tukData['stats'])->pluck('value', 'key');
        $this->assertSame(1, $tukStats['activities_total']);
        $this->assertSame(1, $tukData['documents']['total']);

        $filtered = $this->actingAs($this->superadmin)->get(route('admin.physical-admin.dashboard', ['scheme_id' => $this->scheme2->id]));
        $filtered->assertOk();
        $filteredStats = collect($filtered->viewData('data')['stats'])->pluck('value', 'key');
        $this->assertSame(1, $filteredStats['activities_total']);

        // Cetak: HTML, PDF, dan riwayat pencetakan.
        $this->actingAs($this->adminLsp)->get(route('admin.physical-admin.documents.preview', $record->id))
            ->assertOk()
            ->assertSee('DOKUMEN INTERNAL LSP KOMSINDO')
            ->assertSee(DocumentType::DaftarHadirAsesi->label())
            ->assertSee('Area tanda tangan');

        $pdf = $this->actingAs($this->adminLsp)->get(route('admin.physical-admin.documents.pdf', $record->id));
        $pdf->assertOk();
        $pdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $pdf->getContent());
        $this->assertSame(DocumentStatus::Printed->value, $record->refresh()->status);
        $this->assertSame(1, (int) $record->print_count);

        $log = \App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentPrintLog::query()
            ->where('physical_document_record_id', $record->id)->firstOrFail();
        $this->assertSame('admin_lsp', $log->user_role);
        $this->assertSame($this->tuk1->id, (int) $log->tuk_id);
        $this->assertSame($record->document_number, $log->document_number);
        $this->assertSame($record->version, $log->version);

        $this->actingAs($this->adminLsp)->get(route('admin.physical-admin.print-history.index'))
            ->assertOk()
            ->assertSee((string) $record->document_number);
    }
}
