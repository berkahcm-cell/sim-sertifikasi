<?php

namespace Tests\Feature\CertificationAdministration;

use App\Enums\AttendanceStatus;
use App\Models\User;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Models\AssessmentAdminMinute;
use App\Modules\CertificationAdministration\Models\AssessmentAdminNumberSequence;
use App\Modules\CertificationAdministration\Models\AssessmentAdminPrintLog;
use App\Modules\CertificationAdministration\Models\AssessmentAdminTemplate;
use App\Modules\CertificationAdministration\Services\DocumentNumberGenerator;
use App\Modules\CertificationAdministration\Support\DocumentType;
use App\Modules\CertificationAdministration\Support\MinuteStatus;
use App\Modules\CertificationAdministration\Support\TemplateType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;

final class AssessmentAdministrationMinutesTemplatesTest extends AssessmentAdminTestCase
{
    public function test_minute_draft_workflow_preview_and_print_stays_draft(): void
    {
        $this->addAttendance($this->schedule1->id, $this->reg1->id, AttendanceStatus::Present, '08:05:00', '12:00:00', 'Tepat waktu');

        $response = $this->actingAs($this->adminTuk)
            ->post(route('admin.assessment-admin.minutes.store'), [
                'schedule_id' => $this->schedule1->id,
                'summary' => 'Ringkasan rapat uji',
                'obstacles' => 'Hambatan uji',
                'special_notes' => 'Catatan khusus uji',
            ]);
        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        /** @var AssessmentAdminMinute $minute */
        $minute = AssessmentAdminMinute::query()->orderByDesc('id')->firstOrFail();
        $response->assertRedirect(route('admin.assessment-admin.minutes.show', $minute->id));

        $this->assertSame(MinuteStatus::Draft, $minute->status);
        $this->assertSame(1, $minute->version);
        $this->assertNull($minute->minutes_number);
        $this->assertTrue($minute->is_current);
        $this->assertSame($this->adminTuk->id, $minute->prepared_by);
        $this->assertSame($this->adminTuk->id, $minute->created_by);
        $this->assertSame('Ringkasan rapat uji', $minute->summary);
        $this->assertSame('Hambatan uji', $minute->obstacles);
        $this->assertSame('Catatan khusus uji', $minute->special_notes);
        $this->assertSame($this->schedule1->id, $minute->assessment_schedule_id);
        $this->assertGreaterThanOrEqual(1, $minute->registered_count);
        $this->assertGreaterThanOrEqual(1, $minute->present_count);
        $this->assertNotEmpty($minute->participant_snapshot);
        $this->assertSame('Asesi Satu', $minute->participant_snapshot[0]['applicant']);
        $this->assertNotEmpty($minute->assessor_summary_snapshot);
        $this->assertSame('Asesor Satu', $minute->assessor_summary_snapshot[0]['name']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $minute->content_hash);

        $show = $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.minutes.show', $minute->id));
        $show->assertOk();
        $show->assertSee('Berita Acara Asesmen - JAD-001');
        $show->assertSee('Draf');
        $show->assertSee('Ringkasan rapat uji');

        $preview = $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.minutes.preview', $minute->id));
        $preview->assertOk();
        $preview->assertSee('BERITA ACARA ASESMEN');
        $preview->assertSee('Administrasi Pelaksanaan Asesmen');
        $preview->assertSee('DRAFT');
        $preview->assertSee('Belum Final');
        $preview->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');
        $preview->assertSee('Asesi Satu');
        $preview->assertSee('Asesor Satu');
        $preview->assertSee('Ringkasan rapat uji');
        $preview->assertSee('Hambatan uji');
        $preview->assertSee('Catatan khusus uji');
        $preview->assertSee('Template bawaan internal');

        // Mencetak draf tidak memfinalisasi dan tidak memberi nomor.
        $print = $this->actingAs($this->adminTuk)
            ->withHeader('User-Agent', 'SIM-Minute-Agent/1.0')
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->get(route('admin.assessment-admin.minutes.print', $minute->id));
        $print->assertOk();
        $print->assertSee('window.print()', false);
        $print->assertSee('DRAFT');
        $print->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');

        $minute->refresh();
        $this->assertSame(MinuteStatus::Draft, $minute->status);
        $this->assertNull($minute->minutes_number);

        /** @var AssessmentAdminDocument $document */
        $document = AssessmentAdminDocument::query()
            ->where('registry_key', 'minutes:'.$minute->id)
            ->firstOrFail();
        $this->assertSame('draft', $document->status);
        $this->assertNull($document->document_number);
        $this->assertSame(1, $document->print_count);
        $this->assertSame($this->adminTuk->id, $document->created_by);
        $this->assertSame($this->tuk1->id, $document->tuk_id);
        $this->assertSame($this->schedule1->id, $document->assessment_schedule_id);

        $pdf = $this->actingAs($this->adminTuk)
            ->withHeader('User-Agent', 'SIM-Minute-Agent/1.0')
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->get(route('admin.assessment-admin.minutes.pdf', $minute->id));
        $this->assertPdf($pdf, 'berita-acara-'.$minute->id.'.pdf');

        $minute->refresh();
        $document->refresh();
        $this->assertSame(MinuteStatus::Draft, $minute->status);
        $this->assertNull($minute->minutes_number);
        $this->assertSame('draft', $document->status);
        $this->assertNull($document->document_number);
        $this->assertSame(2, $document->print_count);
        $this->assertSame(2, AssessmentAdminPrintLog::query()->where('assessment_admin_document_id', $document->id)->count());
        $this->assertTrue($document->histories()->where('action', 'print')->exists());
        $this->assertFalse($document->histories()->where('action', 'finalized')->exists());
        $this->assertTrue(AssessmentAdminPrintLog::query()
            ->where('assessment_admin_document_id', $document->id)
            ->get()
            ->every(fn (AssessmentAdminPrintLog $log): bool => $log->ip_address === null || strlen($log->ip_address) === 64));

        // Admin TUK hanya boleh membuat dan mencetak; review/finalisasi bukan wewenangnya.
        $this->actingAs($this->adminTuk)
            ->post(route('admin.assessment-admin.minutes.review', $minute->id), ['review_notes' => 'Coba review'])
            ->assertForbidden();
        $this->actingAs($this->adminTuk)
            ->post(route('admin.assessment-admin.minutes.finalize', $minute->id))
            ->assertForbidden();
        $this->actingAs($this->adminTuk)
            ->post(route('admin.assessment-admin.minutes.revise', $minute->id), ['revision_reason' => 'Alasan uji'])
            ->assertForbidden();
        $this->actingAs($this->adminTuk)
            ->post(route('admin.assessment-admin.minutes.archive', $minute->id))
            ->assertForbidden();

        // Asesor tidak memiliki izin modul berita acara sama sekali.
        $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.minutes.index'))
            ->assertForbidden();
        $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.minutes.preview', $minute->id))
            ->assertForbidden();

        // Admin TUK lain di luar scope tidak dapat membaca berita acara TUK ini.
        $this->actingAs($this->adminTuk)
            ->post(route('admin.assessment-admin.minutes.store'), [
                'schedule_id' => $this->schedule2->id,
                'summary' => 'Lintas TUK',
            ])
            ->assertNotFound();
    }

    public function test_minute_review_finalize_immutability_and_archive(): void
    {
        $minute = $this->createMinute($this->adminLsp);

        // Draf belum boleh finalisasi sebelum review.
        $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.minutes.finalize', $minute->id))
            ->assertRedirect()
            ->assertSessionHasErrors('status');
        $minute->refresh();
        $this->assertSame(MinuteStatus::Draft, $minute->status);
        $this->assertNull($minute->minutes_number);

        $review = $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.minutes.review', $minute->id), [
                'review_notes' => 'Data kehadiran sudah sesuai.',
            ]);
        $review->assertRedirect(route('admin.assessment-admin.minutes.show', $minute->id));
        $review->assertSessionHasNoErrors();

        $minute->refresh();
        $this->assertSame(MinuteStatus::Reviewed, $minute->status);
        $this->assertSame($this->adminLsp->id, $minute->reviewed_by);
        $this->assertNotNull($minute->reviewed_at);
        $this->assertSame('Data kehadiran sudah sesuai.', $minute->review_notes);

        /** @var AssessmentAdminDocument $document */
        $document = AssessmentAdminDocument::query()->where('registry_key', 'minutes:'.$minute->id)->firstOrFail();
        $this->assertSame('reviewed', $document->status);
        $this->assertTrue($document->histories()->where('action', 'reviewed')->exists());

        $reviewedShow = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.minutes.show', $minute->id));
        $reviewedShow->assertOk();
        $reviewedShow->assertSee('Sudah Direview');
        $reviewedShow->assertSee('Data kehadiran sudah sesuai.');

        $finalize = $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.minutes.finalize', $minute->id));
        $finalize->assertRedirect(route('admin.assessment-admin.minutes.show', $minute->id));
        $finalize->assertSessionHasNoErrors();

        $minute->refresh();
        $document->refresh();
        $year = now('Asia/Jakarta')->format('Y');
        $this->assertSame(MinuteStatus::Final, $minute->status);
        $this->assertSame($this->adminLsp->id, $minute->finalized_by);
        $this->assertNotNull($minute->finalized_at);
        $this->assertTrue($minute->is_current);
        $this->assertSame("BA/KOM/{$year}/00001", $minute->minutes_number);
        $this->assertSame($minute->minutes_number, $document->document_number);
        $this->assertSame('final', $document->status);
        $this->assertSame($this->adminLsp->id, $document->finalized_by);
        $this->assertTrue($document->histories()->where('action', 'finalized')->exists());

        $originalNumber = $minute->minutes_number;
        $this->assertNotNull($originalNumber);

        // Isi berita acara final tidak dapat diubah atau dihapus.
        try {
            $minute->forceFill(['summary' => 'Diubah paksa setelah final'])->save();
            $this->fail('Berita acara final seharusnya menolak perubahan isi.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('immutable', $exception->getMessage());
        }
        $minute->refresh();
        $this->assertSame('Ringkasan rapat uji', $minute->summary);

        try {
            $minute->delete();
            $this->fail('Berita acara asesmen seharusnya tidak dapat dihapus.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('tidak boleh dihapus', $exception->getMessage());
        }
        $this->assertDatabaseHas('assessment_admin_minutes', ['id' => $minute->id]);

        // Status final tidak dapat direview ulang.
        $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.minutes.review', $minute->id), ['review_notes' => 'Ubah review'])
            ->assertRedirect()
            ->assertSessionHasErrors('status');
        $minute->refresh();
        $this->assertSame(MinuteStatus::Final, $minute->status);
        $this->assertSame($originalNumber, $minute->minutes_number);

        // Cetak final tidak mengubah nomor dan tidak memunculkan label DRAFT.
        $print = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.minutes.print', $minute->id));
        $print->assertOk();
        $print->assertSee('FINAL');
        $print->assertSee($originalNumber);
        $print->assertDontSee('Belum Final');

        $pdfFilename = 'berita-acara-'.str_replace('/', '-', $originalNumber).'.pdf';
        $pdf = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.minutes.pdf', $minute->id));
        $this->assertPdf($pdf, $pdfFilename);

        $minute->refresh();
        $document->refresh();
        $this->assertSame(MinuteStatus::Final, $minute->status);
        $this->assertSame($originalNumber, $minute->minutes_number);
        $this->assertSame('final', $document->status);
        $this->assertSame($originalNumber, $document->document_number);
        $this->assertSame(2, $document->print_count);

        // Admin TUK boleh melihat berita acara final dalam TUK-nya saja.
        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.minutes.show', $minute->id))
            ->assertOk()
            ->assertSee($originalNumber);

        $archive = $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.minutes.archive', $minute->id));
        $archive->assertRedirect(route('admin.assessment-admin.minutes.show', $minute->id));
        $archive->assertSessionHasNoErrors();

        $minute->refresh();
        $document->refresh();
        $this->assertNotNull($minute->archived_at);
        $this->assertFalse($minute->is_current);
        $this->assertSame(MinuteStatus::Final, $minute->status);
        $this->assertSame('archived', $document->status);
        $this->assertNotNull($document->archived_at);
        $this->assertTrue($document->histories()->where('action', 'archived')->exists());

        $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.minutes.archive', $minute->id))
            ->assertRedirect()
            ->assertSessionHasErrors('status');
        $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.minutes.revise', $minute->id), ['revision_reason' => 'Revisi setelah arsip'])
            ->assertRedirect()
            ->assertSessionHasErrors('status');
    }

    public function test_minute_revision_requires_reason_tracks_history_and_supersedes(): void
    {
        $first = $this->createMinute($this->adminLsp);

        $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.minutes.review', $first->id), ['review_notes' => 'Siap final'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.minutes.finalize', $first->id))
            ->assertSessionHasNoErrors();

        $first->refresh();
        $this->assertSame(MinuteStatus::Final, $first->status);
        $firstNumber = (string) $first->minutes_number;
        $this->assertNotSame('', $firstNumber);

        /** @var AssessmentAdminDocument $firstDocument */
        $firstDocument = AssessmentAdminDocument::query()->where('registry_key', 'minutes:'.$first->id)->firstOrFail();

        // Revisi tanpa alasan memadai ditolak.
        $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.minutes.revise', $first->id), ['revision_reason' => 'abc'])
            ->assertRedirect()
            ->assertSessionHasErrors('revision_reason');
        $this->assertSame(0, AssessmentAdminMinute::query()->where('revision_of_id', $first->id)->count());

        $reason = 'Koreksi data kehadiran peserta';
        $revise = $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.minutes.revise', $first->id), ['revision_reason' => $reason]);
        $revise->assertSessionHasNoErrors();

        /** @var AssessmentAdminMinute $revision */
        $revision = AssessmentAdminMinute::query()->where('revision_of_id', $first->id)->firstOrFail();
        $revise->assertRedirect(route('admin.assessment-admin.minutes.show', $revision->id));

        $this->assertSame(2, $revision->version);
        $this->assertSame(MinuteStatus::Draft, $revision->status);
        $this->assertFalse($revision->is_current);
        $this->assertNull($revision->minutes_number);
        $this->assertSame($first->id, $revision->revision_of_id);
        $this->assertSame($reason, $revision->revision_reason);
        $this->assertSame($first->summary, $revision->summary);
        $this->assertSame($first->title, $revision->title);
        $this->assertSame($this->adminLsp->id, $revision->created_by);

        $first->refresh();
        $this->assertSame(MinuteStatus::Final, $first->status);
        $this->assertTrue($first->is_current);
        $this->assertSame($firstNumber, $first->minutes_number);

        /** @var AssessmentAdminDocument $revisionDocument */
        $revisionDocument = AssessmentAdminDocument::query()->where('registry_key', 'minutes:'.$revision->id)->firstOrFail();
        $this->assertSame('draft', $revisionDocument->status);
        $this->assertNull($revisionDocument->document_number);
        $this->assertSame($firstDocument->id, $revisionDocument->revision_of_id);
        $this->assertSame($reason, $revisionDocument->revision_reason);
        $this->assertTrue($revisionDocument->histories()->where('action', 'revision_created')->where('reason', $reason)->exists());

        $firstDocument->refresh();
        $this->assertSame('final', $firstDocument->status);
        $this->assertSame($firstNumber, $firstDocument->document_number);

        // Selama revisi belum final, revisi lain dan finalisasi draf ditolak.
        $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.minutes.revise', $first->id), ['revision_reason' => 'Revisi kedua saat draf'])
            ->assertRedirect()
            ->assertSessionHasErrors('status');
        $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.minutes.finalize', $revision->id))
            ->assertRedirect()
            ->assertSessionHasErrors('status');

        $firstShow = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.minutes.show', $first->id));
        $firstShow->assertOk();
        $firstShow->assertSee('Versi 2');
        $firstShow->assertSee($reason);

        $revisionShow = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.minutes.show', $revision->id));
        $revisionShow->assertOk();
        $revisionShow->assertSee('Revisi dari');
        $revisionShow->assertSee($reason);

        // Revisi harus direview lalu difinalisasi untuk menggantikan versi lama.
        $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.minutes.review', $revision->id), ['review_notes' => 'Revisi sudah benar'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.minutes.finalize', $revision->id))
            ->assertSessionHasNoErrors();

        $revision->refresh();
        $first->refresh();
        $revisionDocument->refresh();
        $firstDocument->refresh();

        $this->assertSame(MinuteStatus::Final, $revision->status);
        $this->assertTrue($revision->is_current);
        $this->assertNotNull($revision->minutes_number);
        $this->assertNotSame($firstNumber, $revision->minutes_number);
        $this->assertStringStartsWith('BA/KOM/', (string) $revision->minutes_number);

        $this->assertSame(MinuteStatus::Final, $first->status);
        $this->assertFalse($first->is_current);
        $this->assertSame($firstNumber, $first->minutes_number);

        $this->assertSame('final', $revisionDocument->status);
        $this->assertSame($revision->minutes_number, $revisionDocument->document_number);
        $this->assertSame('superseded', $firstDocument->status);
        $this->assertTrue($firstDocument->histories()->where('action', 'superseded')->where('reason', $reason)->exists());
        $this->assertTrue($revisionDocument->histories()->where('action', 'finalized')->exists());

        $pdf = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.minutes.pdf', $revision->id));
        $this->assertPdf($pdf, 'berita-acara-'.str_replace('/', '-', (string) $revision->minutes_number).'.pdf');
    }

    public function test_document_templates_crud_preview_activation_and_versioning(): void
    {
        $this->assertSame([
            'attendance', 'assignment_letter', 'minutes', 'assessment_form',
            'assessment_result', 'assessor_recommendation', 'certification_decision',
        ], array_keys(TemplateType::options()));

        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.templates.index'))
            ->assertForbidden();
        $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.templates.index'))
            ->assertForbidden();

        $index = $this->actingAs($this->adminLsp)->get(route('admin.assessment-admin.templates.index'));
        $index->assertOk();
        $index->assertSee('Template Dokumen Administrasi');
        $index->assertSee('7 jenis template internal');

        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.templates.create'))
            ->assertOk()
            ->assertSee('Buat Template Dokumen');

        $createA = $this->actingAs($this->adminLsp)->post(route('admin.assessment-admin.templates.store'), [
            'code' => 'TPL-DH-A',
            'name' => 'Template Daftar Hadir A',
            'document_type' => 'attendance',
            'version' => 1,
            'orientation' => 'portrait',
            'is_active' => 1,
            'header_title' => 'LSP Komsindo Internal',
            'header_subtitle' => 'Alamat Uji',
            'kop_text' => 'Kop Uji A',
            'header_html' => '<b>Header Uji</b>',
            'footer_text' => 'Footer Uji A',
            'signer_config' => [
                ['label' => 'Asesor Uji', 'name' => 'Asesor Satu', 'title' => 'Asesor'],
                ['label' => 'Admin Uji', 'name' => 'Admin LSP', 'title' => 'Admin'],
            ],
        ]);
        $createA->assertSessionHasNoErrors();
        /** @var AssessmentAdminTemplate $firstTemplate */
        $firstTemplate = AssessmentAdminTemplate::query()->where('code', 'TPL-DH-A')->firstOrFail();
        $createA->assertRedirect(route('admin.assessment-admin.templates.edit', $firstTemplate->id));
        $this->assertSame('attendance', $firstTemplate->document_type);
        $this->assertSame('A4', $firstTemplate->paper_size);
        $this->assertSame('portrait', $firstTemplate->orientation);
        $this->assertSame(1, $firstTemplate->version);
        $this->assertTrue($firstTemplate->is_active);
        $this->assertSame($this->adminLsp->id, $firstTemplate->created_by);
        $this->assertSame('LSP Komsindo Internal', $firstTemplate->header_title);
        $this->assertSame('Kop Uji A', $firstTemplate->kop_text);
        $this->assertSame('Footer Uji A', $firstTemplate->footer_text);
        $this->assertCount(2, $firstTemplate->signer_config);

        // Template aktif kedua untuk jenis yang sama menonaktifkan yang pertama.
        $createB = $this->actingAs($this->adminLsp)->post(route('admin.assessment-admin.templates.store'), [
            'code' => 'TPL-DH-B',
            'name' => 'Template Daftar Hadir B',
            'document_type' => 'attendance',
            'version' => 1,
            'orientation' => 'portrait',
            'is_active' => 1,
            'header_title' => 'Header B',
            'footer_text' => 'Footer B',
            'signer_config' => [
                ['label' => 'Penandatangan B', 'name' => 'Admin LSP', 'title' => 'Admin'],
            ],
        ]);
        $createB->assertSessionHasNoErrors();
        /** @var AssessmentAdminTemplate $secondTemplate */
        $secondTemplate = AssessmentAdminTemplate::query()->where('code', 'TPL-DH-B')->firstOrFail();
        $firstTemplate->refresh();
        $this->assertFalse($firstTemplate->is_active);
        $this->assertTrue($secondTemplate->is_active);
        $this->assertSame($secondTemplate->id, AssessmentAdminTemplate::query()->forType('attendance')->where('is_active', true)->value('id'));

        // Kode duplikat dan input tidak valid ditolak.
        $this->actingAs($this->adminLsp)->post(route('admin.assessment-admin.templates.store'), [
            'code' => 'TPL-DH-A',
            'name' => 'Duplikat',
            'document_type' => 'attendance',
            'orientation' => 'portrait',
            'is_active' => 1,
        ])->assertRedirect()->assertSessionHasErrors('code');
        $this->actingAs($this->adminLsp)->post(route('admin.assessment-admin.templates.store'), [
            'code' => 'TPL-BAD-1',
            'name' => 'Jenis Salah',
            'document_type' => 'tidak_dikenal',
            'orientation' => 'portrait',
            'is_active' => 1,
        ])->assertRedirect()->assertSessionHasErrors('document_type');

        // Update tanpa version menaikkan versi dan mengganti orientasi A4.
        $update = $this->actingAs($this->adminLsp)
            ->put(route('admin.assessment-admin.templates.update', $secondTemplate->id), [
                'name' => 'Template Daftar Hadir B Revisi',
                'document_type' => 'attendance',
                'orientation' => 'landscape',
                'is_active' => 1,
                'header_title' => 'Header B Revisi',
                'header_subtitle' => 'Alamat B',
                'kop_text' => 'Kop B',
                'footer_text' => 'Footer B',
                'signer_config' => [
                    ['label' => 'Penandatangan B', 'name' => 'Admin LSP', 'title' => 'Admin'],
                    ['label' => 'Pemeriksa B', 'name' => 'Superadmin', 'title' => 'Pemeriksa'],
                ],
            ]);
        $update->assertSessionHasNoErrors();
        $update->assertRedirect(route('admin.assessment-admin.templates.edit', $secondTemplate->id));

        $secondTemplate->refresh();
        $this->assertSame('Template Daftar Hadir B Revisi', $secondTemplate->name);
        $this->assertSame(2, $secondTemplate->version);
        $this->assertSame('landscape', $secondTemplate->orientation);
        $this->assertSame('A4', $secondTemplate->paper_size);
        $this->assertSame('Header B Revisi', $secondTemplate->header_title);
        $this->assertSame('Footer B', $secondTemplate->footer_text);
        $this->assertSame($this->adminLsp->id, $secondTemplate->updated_by);

        // Update dengan jenis dokumen tidak valid ditolak.
        $this->actingAs($this->adminLsp)
            ->put(route('admin.assessment-admin.templates.update', $secondTemplate->id), [
                'name' => 'Tidak Valid',
                'document_type' => 'salah',
                'orientation' => 'landscape',
                'is_active' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('document_type');

        $preview = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.templates.preview', $secondTemplate->id));
        $preview->assertOk();
        $preview->assertSee('PRATINJAU TEMPLATE - Template Daftar Hadir B Revisi');
        $preview->assertSee('A4 Lanskap');
        $preview->assertSee('Contoh Blok Identitas');
        $preview->assertSee('Contoh Blok Tabel');
        $preview->assertSee('Header B Revisi');
        $preview->assertSee('Kop B');
        $preview->assertSee('Footer B');
        $preview->assertSee('Penandatangan B');
        $preview->assertSee('Template: TPL-DH-B v2');
        $preview->assertSee('DRAFT');
        $preview->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');

        $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.templates.preview', $secondTemplate->id))
            ->assertForbidden();

        // Aktivasi/deaktivasi dan filter daftar template.
        $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.templates.activate', $firstTemplate->id))
            ->assertRedirect(route('admin.assessment-admin.templates.index'))
            ->assertSessionHasNoErrors();
        $firstTemplate->refresh();
        $secondTemplate->refresh();
        $this->assertTrue($firstTemplate->is_active);
        $this->assertFalse($secondTemplate->is_active);

        $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.templates.deactivate', $firstTemplate->id))
            ->assertRedirect(route('admin.assessment-admin.templates.index'))
            ->assertSessionHasNoErrors();
        $firstTemplate->refresh();
        $this->assertFalse($firstTemplate->is_active);
        $this->assertSame(0, AssessmentAdminTemplate::query()->forType('attendance')->where('is_active', true)->count());

        $filtered = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.templates.index', ['type' => 'attendance', 'active' => '0']));
        $filtered->assertOk();
        $filtered->assertSee('TPL-DH-A');
        $filtered->assertSee('TPL-DH-B');
        $this->assertSame(2, $filtered->viewData('templates')->total());

        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.templates.index', ['type' => 'tidak-ada']))
            ->assertRedirect()
            ->assertSessionHasErrors('type');

        $this->actingAs($this->superadmin)
            ->get(route('admin.assessment-admin.templates.index'))
            ->assertOk();
    }

    public function test_template_logo_upload_and_landscape_print_layout(): void
    {
        Storage::fake('local');

        $create = $this->actingAs($this->adminLsp)->post(route('admin.assessment-admin.templates.store'), [
            'code' => 'TPL-BA-L',
            'name' => 'Template Berita Acara Lanskap',
            'document_type' => 'minutes',
            'version' => 1,
            'orientation' => 'landscape',
            'is_active' => 1,
            'header_title' => 'KOP UJI LANSKAP',
            'header_subtitle' => 'Alamat KOP Uji',
            'kop_text' => 'Kop Uji Lanskap',
            'footer_text' => 'Footer Uji Lanskap',
            'signer_config' => [
                ['label' => 'Penyusun Uji', 'name' => 'Admin LSP', 'title' => 'Admin'],
                ['label' => 'Pemeriksa Uji', 'name' => 'Superadmin', 'title' => 'Pemeriksa'],
            ],
        ]);
        $create->assertSessionHasNoErrors();
        /** @var AssessmentAdminTemplate $template */
        $template = AssessmentAdminTemplate::query()->where('code', 'TPL-BA-L')->firstOrFail();

        $logo = UploadedFile::fake()->image('logo.png', 120, 120);
        $upload = $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.templates.logo', $template->id), ['logo' => $logo]);
        $upload->assertSessionHasNoErrors();
        $upload->assertRedirect(route('admin.assessment-admin.templates.edit', $template->id));

        $template->refresh();
        $this->assertNotNull($template->logo_path);
        $this->assertStringStartsWith('assessment-admin/templates/'.$template->id.'/', $template->logo_path);
        $this->assertSame('image/png', $template->logo_mime);
        Storage::disk('local')->assertExists($template->logo_path);
        $oldPath = (string) $template->logo_path;

        // File bukan gambar ditolak dan logo lama tidak berubah.
        $bad = UploadedFile::fake()->create('logo.txt', 5, 'text/plain');
        $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.templates.logo', $template->id), ['logo' => $bad])
            ->assertRedirect()
            ->assertSessionHasErrors('logo');
        $template->refresh();
        $this->assertSame($oldPath, $template->logo_path);
        Storage::disk('local')->assertExists($oldPath);

        // Unggah ulang mengganti logo dan menghapus file lama.
        $replacement = UploadedFile::fake()->image('logo-baru.png', 90, 90);
        $this->actingAs($this->adminLsp)
            ->post(route('admin.assessment-admin.templates.logo', $template->id), ['logo' => $replacement])
            ->assertRedirect(route('admin.assessment-admin.templates.edit', $template->id))
            ->assertSessionHasNoErrors();
        $template->refresh();
        $newPath = (string) $template->logo_path;
        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('local')->assertExists($newPath);
        Storage::disk('local')->assertMissing($oldPath);

        $preview = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.templates.preview', $template->id));
        $preview->assertOk();
        $preview->assertSee('KOP UJI LANSKAP');
        $preview->assertSee('Kop Uji Lanskap');
        $preview->assertSee('Footer Uji Lanskap');
        $preview->assertSee('Penyusun Uji');
        $preview->assertSee('Pemeriksa Uji');
        $preview->assertSee('data:image/png;base64,', false);
        $preview->assertSee('Template: TPL-BA-L v1');
        $preview->assertSee('size: A4 landscape', false);
        $preview->assertSee('DRAFT');
        $preview->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');

        $minute = $this->createMinute($this->adminLsp);

        $print = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.minutes.print', $minute->id));
        $print->assertOk();
        $print->assertSee('BERITA ACARA ASESMEN');
        $print->assertSee('KOP UJI LANSKAP');
        $print->assertSee('Kop Uji Lanskap');
        $print->assertSee('Footer Uji Lanskap');
        $print->assertSee('Penyusun Uji');
        $print->assertSee('Pemeriksa Uji');
        $print->assertSee('Template: TPL-BA-L v1');
        $print->assertSee('size: A4 landscape', false);
        $print->assertSee('data:image/png;base64,', false);
        $print->assertSee('DRAFT');
        $print->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');
        $print->assertSee('bukan dokumen resmi BNSP', false);

        $pdf = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.minutes.pdf', $minute->id));
        $this->assertPdf($pdf, 'berita-acara-'.$minute->id.'.pdf');

        $this->actingAs($this->adminTuk)
            ->post(route('admin.assessment-admin.templates.logo', $template->id), ['logo' => UploadedFile::fake()->image('x.png')])
            ->assertForbidden();
    }

    public function test_document_numbering_validation_atomic_sequences_and_access(): void
    {
        $year = now('Asia/Jakarta')->format('Y');
        $numbers = app(DocumentNumberGenerator::class);

        $defaults = $numbers->defaults();
        $this->assertSame(DocumentType::values(), array_keys($defaults));
        $this->assertCount(9, $defaults);
        $this->assertSame('DHA', $defaults['attendance_applicant']['prefix']);
        $this->assertSame('BA', $defaults['minutes']['prefix']);
        $this->assertSame('KEP', $defaults['decisions']['prefix']);
        $this->assertTrue(collect($defaults)->every(fn (array $row): bool => $row['prefix'] !== '' && str_contains($row['format'], '{sequence}')));

        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.numbering.edit'))
            ->assertForbidden();
        $this->actingAs($this->asesor1User)
            ->put(route('admin.assessment-admin.numbering.update'), [])
            ->assertForbidden();

        $edit = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.numbering.edit', ['period' => $year]));
        $edit->assertOk();
        $edit->assertSee('Konfigurasi Penomoran Dokumen');
        $rows = collect($edit->viewData('rows'));
        $this->assertCount(9, $rows);
        $this->assertTrue($rows->every(fn (array $row): bool => $row['existing'] === false));
        foreach (['Daftar Hadir Asesi', 'Berita Acara Asesmen', 'Keputusan Sertifikasi'] as $label) {
            $edit->assertSee($label);
        }

        $basePayload = [
            'document_type' => 'minutes',
            'period' => $year,
            'prefix' => 'ba',
            'format' => '{prefix}/{org}/{period}/{sequence}',
            'sequence' => 5,
            'sequence_length' => 4,
            'organization_code' => 'kom',
        ];

        $update = $this->actingAs($this->adminLsp)
            ->put(route('admin.assessment-admin.numbering.update'), $basePayload);
        $update->assertRedirect(route('admin.assessment-admin.numbering.edit', ['period' => $year]));
        $update->assertSessionHasNoErrors();

        /** @var AssessmentAdminNumberSequence $sequence */
        $sequence = AssessmentAdminNumberSequence::query()->forPeriod('minutes', $year)->firstOrFail();
        $this->assertSame('BA', $sequence->prefix);
        $this->assertSame('KOM', $sequence->organization_code);
        $this->assertSame('{prefix}/{org}/{period}/{sequence}', $sequence->format);
        $this->assertSame(5, $sequence->sequence);
        $this->assertSame(4, $sequence->sequence_length);
        $this->assertSame($this->adminLsp->id, $sequence->updated_by);

        $configured = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.numbering.edit', ['period' => $year]));
        $configured->assertOk();
        $configured->assertSee('Terkonfigurasi');
        $configured->assertSee("BA/KOM/{$year}/0006");

        // Validasi input HTTP dan penjaga layanan tidak mengubah data tersimpan.
        $invalidCases = [
            ['document_type' => 'tidak_dikenal', 'error' => 'document_type'],
            ['period' => 'abcd', 'error' => 'period'],
            ['prefix' => 'BAD PREFIX', 'error' => 'prefix'],
            ['format' => 'TANPA-TOKEN', 'error' => 'format'],
            ['sequence' => -1, 'error' => 'sequence'],
            ['sequence_length' => 0, 'error' => 'sequence_length'],
            ['sequence_length' => 11, 'error' => 'sequence_length'],
            ['organization_code' => 'bad code!', 'error' => 'organization_code'],
        ];
        foreach ($invalidCases as $case) {
            $error = $case['error'];
            unset($case['error']);
            $this->actingAs($this->adminLsp)
                ->put(route('admin.assessment-admin.numbering.update'), array_merge($basePayload, $case))
                ->assertRedirect()
                ->assertSessionHasErrors($error);
        }

        $guardCases = [
            'period' => ['period' => '26'],
            'format' => ['format' => '{prefix}/{org}/{year}'],
            'prefix' => ['prefix' => 'PREFIX BURUK'],
            'document_type' => ['document_type' => 'salah'],
        ];
        foreach ($guardCases as $field => $override) {
            $payload = array_merge($basePayload, $override);
            try {
                $numbers->configure(
                    (string) $payload['document_type'],
                    (string) $payload['period'],
                    [
                        'prefix' => (string) $payload['prefix'],
                        'format' => (string) $payload['format'],
                        'sequence' => (int) $payload['sequence'],
                        'sequence_length' => (int) $payload['sequence_length'],
                        'organization_code' => (string) $payload['organization_code'],
                    ],
                    $this->adminLsp,
                );
                $this->fail("Konfigurasi tidak valid seharusnya ditolak untuk field {$field}.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey($field, $exception->errors());
            }
        }

        $sequence->refresh();
        $this->assertSame(5, $sequence->sequence);
        $this->assertSame('BA', $sequence->prefix);
        $this->assertSame(1, AssessmentAdminNumberSequence::query()->count());

        $this->actingAs($this->adminTuk)
            ->put(route('admin.assessment-admin.numbering.update'), $basePayload)
            ->assertForbidden();
        $this->assertSame(5, $sequence->fresh()->sequence);

        // Nomor dibuat berurutan secara atomik melalui transaksi + lock.
        $this->assertSame("BA/KOM/{$year}/0006", $numbers->generate(DocumentType::Minutes, $this->adminLsp, $year));
        $sequence->refresh();
        $this->assertSame(6, $sequence->sequence);
        $this->assertNotNull($sequence->last_generated_at);
        $this->assertSame("BA/KOM/{$year}/0007", $numbers->generate(DocumentType::Minutes, $this->adminLsp, $year));
        $sequence->refresh();
        $this->assertSame(7, $sequence->sequence);

        // Nomor yang sudah dipakai dokumen dilewati secara aman.
        AssessmentAdminDocument::query()->create([
            'registry_key' => 'collision-test:'.$year,
            'document_type' => DocumentType::Minutes->value,
            'document_number' => "BA/KOM/{$year}/0008",
            'title' => 'Dokumen tabrakan nomor',
            'version' => 1,
            'status' => 'draft',
            'created_by' => $this->adminLsp->id,
        ]);
        $this->assertSame("BA/KOM/{$year}/0009", $numbers->generate(DocumentType::Minutes, $this->adminLsp, $year));
        $sequence->refresh();
        $this->assertSame(9, $sequence->sequence);

        // Jenis dokumen lain memiliki urutan terpisah dan konfigurasi sendiri.
        $this->actingAs($this->adminLsp)->put(route('admin.assessment-admin.numbering.update'), [
            'document_type' => 'results',
            'period' => $year,
            'prefix' => 'uji',
            'format' => '{prefix}/{org}/{year}/{sequence}',
            'sequence' => 0,
            'sequence_length' => 3,
            'organization_code' => 'lsp',
        ])->assertSessionHasNoErrors();

        $this->assertSame("UJI/LSP/{$year}/001", $numbers->generate(DocumentType::Results, $this->adminLsp, $year));
        $this->assertSame("UJI/LSP/{$year}/002", $numbers->generate(DocumentType::Results, $this->adminLsp, $year));
        $this->assertSame("BA/KOM/{$year}/0010", $numbers->generate(DocumentType::Minutes, $this->adminLsp, $year));
        $this->assertSame(2, AssessmentAdminNumberSequence::query()->forPeriod('results', $year)->value('sequence'));
        $this->assertSame(10, $sequence->fresh()->sequence);

        $this->actingAs($this->superadmin)
            ->get(route('admin.assessment-admin.numbering.edit', ['period' => $year]))
            ->assertOk();
    }

    private function createMinute(User $actor, array $overrides = []): AssessmentAdminMinute
    {
        $response = $this->actingAs($actor)->post(route('admin.assessment-admin.minutes.store'), array_merge([
            'schedule_id' => $this->schedule1->id,
            'summary' => 'Ringkasan rapat uji',
            'obstacles' => 'Hambatan uji',
            'special_notes' => 'Catatan khusus uji',
        ], $overrides));
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        /** @var AssessmentAdminMinute $minute */
        $minute = AssessmentAdminMinute::query()->orderByDesc('id')->firstOrFail();

        return $minute;
    }
}
