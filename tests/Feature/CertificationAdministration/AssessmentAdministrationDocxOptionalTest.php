<?php

namespace Tests\Feature\CertificationAdministration;

use App\Enums\AssessmentResultStatus;
use App\Enums\AttendanceStatus;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Models\AssessmentAdminMinute;
use App\Modules\CertificationAdministration\Models\AssessmentAdminPrintLog;
use App\Modules\CertificationAdministration\Models\AssessmentAdminTemplate;
use App\Modules\CertificationAdministration\Services\PrintDocumentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

final class AssessmentAdministrationDocxOptionalTest extends AssessmentAdminTestCase
{
    public function test_docx_export_all_printable_documents_private_headers_template_logo_and_logs(): void
    {
        Storage::fake('local');

        $this->addAttendance($this->schedule1->id, $this->reg1->id, AttendanceStatus::Present, '08:05:00', '12:00:00', 'Tepat waktu');

        $createTemplate = $this->actingAs($this->adminLsp)->post(route('admin.assessment-admin.templates.store'), [
            'code' => 'TPL-DOCX',
            'name' => 'Template Berita Acara DOCX',
            'document_type' => 'minutes',
            'version' => 1,
            'orientation' => 'landscape',
            'is_active' => 1,
            'header_title' => 'KOP UJI DOCX',
            'header_subtitle' => 'Alamat KOP Uji DOCX',
            'kop_text' => 'Kop Uji DOCX',
            'footer_text' => 'Footer Uji DOCX',
            'signer_config' => [
                ['label' => 'Penyusun Uji', 'name' => 'Admin LSP', 'title' => 'Admin'],
                ['label' => 'Pemeriksa Uji', 'name' => 'Superadmin', 'title' => 'Pemeriksa'],
            ],
        ]);
        $createTemplate->assertSessionHasNoErrors();
        /** @var AssessmentAdminTemplate $template */
        $template = AssessmentAdminTemplate::query()->where('code', 'TPL-DOCX')->firstOrFail();

        $upload = $this->actingAs($this->adminLsp)->post(route('admin.assessment-admin.templates.logo', $template->id), [
            'logo' => UploadedFile::fake()->image('logo.png', 120, 120),
        ]);
        $upload->assertSessionHasNoErrors();
        $template->refresh();
        $this->assertNotNull($template->logo_path);

        $minuteResponse = $this->actingAs($this->adminTuk)->post(route('admin.assessment-admin.minutes.store'), [
            'schedule_id' => $this->schedule1->id,
            'summary' => 'Ringkasan rapat uji DOCX',
            'obstacles' => 'Hambatan uji DOCX',
            'special_notes' => 'Catatan khusus DOCX',
        ]);
        $minuteResponse->assertSessionHasNoErrors();
        /** @var AssessmentAdminMinute $minute */
        $minute = AssessmentAdminMinute::query()->orderByDesc('id')->firstOrFail();

        $documents = [
            [
                'route' => route('admin.assessment-admin.attendance.applicant.docx', $this->schedule1->id),
                'user' => $this->adminTuk,
                'filename' => 'daftar-hadir-asesi-JAD-001.docx',
                'expected' => ['DAFTAR HADIR ASESI', 'JAD-001', 'Asesi Satu', 'DOKUMEN INTERNAL LSP KOMSINDO'],
            ],
            [
                'route' => route('admin.assessment-admin.attendance.assessor.docx', $this->schedule1->id),
                'user' => $this->adminLsp,
                'filename' => 'daftar-hadir-asesor-JAD-001.docx',
                'expected' => ['DAFTAR HADIR ASESOR', 'JAD-001', 'Asesor Satu', 'DOKUMEN INTERNAL LSP KOMSINDO'],
            ],
            [
                'route' => route('admin.assessment-admin.assignment-letters.docx', $this->sa1->id),
                'user' => $this->adminLsp,
                'filename' => 'surat-tugas-SASG-001.docx',
                'expected' => ['SURAT TUGAS ASESOR', 'SASG-001', 'Asesor Satu', 'DOKUMEN INTERNAL LSP KOMSINDO'],
            ],
            [
                'route' => route('admin.assessment-admin.preparation.docx', $this->schedule1->id),
                'user' => $this->adminTuk,
                'filename' => 'dokumen-persiapan-JAD-001.docx',
                'expected' => ['DOKUMEN PERSIAPAN ASESMEN', 'JAD-001', 'KUK-001', 'DOKUMEN INTERNAL LSP KOMSINDO'],
            ],
            [
                'route' => route('admin.assessment-admin.forms.docx', $this->observationExecutionInstrument->id),
                'user' => $this->adminLsp,
                'filename' => 'formulir-observation-ASE-001.docx',
                'expected' => ['Formulir Pelaksanaan', 'Formulir Observasi', 'OBS-01', 'DOKUMEN INTERNAL LSP KOMSINDO'],
            ],
            [
                'route' => route('admin.assessment-admin.results.docx', $this->result1->id),
                'user' => $this->adminTuk,
                'filename' => 'hasil-asesmen-RES-001.docx',
                'expected' => ['LAPORAN HASIL ASESMEN', 'RES-001', 'KUK-001', 'DOKUMEN INTERNAL LSP KOMSINDO'],
            ],
            [
                'route' => route('admin.assessment-admin.results.recap-docx', ['schedule_id' => $this->schedule1->id]),
                'user' => $this->adminLsp,
                'filename' => 'rekap-hasil-asesmen.docx',
                'expected' => ['REKAPITULASI HASIL ASESMEN', 'RES-001', 'DOKUMEN INTERNAL LSP KOMSINDO'],
            ],
            [
                'route' => route('admin.assessment-admin.recommendations.docx', $this->result1->id),
                'user' => $this->asesor1User,
                'filename' => 'rekomendasi-asesor-RES-001.docx',
                'expected' => ['REKOMENDASI ASESOR', 'RES-001', 'DOKUMEN INTERNAL LSP KOMSINDO'],
            ],
            [
                'route' => route('admin.assessment-admin.decisions.docx', $this->decision1->id),
                'user' => $this->adminLsp,
                'filename' => 'keputusan-sertifikasi-KEP-001.docx',
                'expected' => ['KEPUTUSAN SERTIFIKASI', 'KEP-001', 'DOKUMEN INTERNAL LSP KOMSINDO'],
            ],
        ];

        foreach ($documents as $document) {
            $response = $this->actingAs($document['user'])->get($document['route']);
            $this->assertDocx($response, $document['filename'], $document['expected']);
        }

        // Template aktif berlogo, kop, footer, penandatangan, dan orientasi lanskap ikut ke DOCX.
        $minuteDocx = $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.minutes.docx', $minute->id));
        $parsed = $this->assertDocx($minuteDocx, 'berita-acara-'.$minute->id.'.docx', [
            'BERITA ACARA ASESMEN',
            'Ringkasan rapat uji DOCX',
            'Hambatan uji DOCX',
            'Catatan khusus DOCX',
            'KOP UJI DOCX',
            'Kop Uji DOCX',
            'Footer Uji DOCX',
            'Penyusun Uji',
            'Pemeriksa Uji',
            'Template: TPL-DOCX v1',
            'DOKUMEN INTERNAL LSP KOMSINDO',
        ]);
        $this->assertContains('word/media/logo.png', $parsed['entries']);
        $this->assertStringContainsString('w:orient="landscape"', $parsed['document']);
        $this->assertStringContainsString('rId3', $parsed['document']);
        $this->assertStringContainsString('media/logo.png', $parsed['rels']);
        $this->assertStringContainsString('TPL-DOCX', html_entity_decode($parsed['document'], ENT_QUOTES | ENT_XML1, 'UTF-8'));

        // Format DOCX tercatat pada print log dan riwayat dokumen.
        $docxLogs = AssessmentAdminPrintLog::query()->where('format', 'docx')->get();
        $this->assertGreaterThanOrEqual(count($documents) + 1, $docxLogs->count());
        $this->assertTrue($docxLogs->every(fn (AssessmentAdminPrintLog $log): bool => $log->action === 'docx'));
        $this->assertTrue($docxLogs->every(fn (AssessmentAdminPrintLog $log): bool => $log->ip_address === null || strlen($log->ip_address) === 64));

        $minuteDocument = AssessmentAdminDocument::query()->where('registry_key', 'minutes:'.$minute->id)->firstOrFail();
        $this->assertTrue($minuteDocument->histories()->where('action', 'docx')->exists());
        $this->assertSame('draft', $minuteDocument->status);
    }

    public function test_docx_buttons_visible_on_print_pages(): void
    {
        $this->addAttendance($this->schedule1->id, $this->reg1->id, AttendanceStatus::Present, '08:05:00', '12:00:00');

        $minuteResponse = $this->actingAs($this->adminLsp)->post(route('admin.assessment-admin.minutes.store'), [
            'schedule_id' => $this->schedule1->id,
            'summary' => 'Ringkasan tombol DOCX',
        ]);
        $minuteResponse->assertRedirect();
        /** @var AssessmentAdminMinute $minute */
        $minute = AssessmentAdminMinute::query()->orderByDesc('id')->firstOrFail();

        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.attendance.applicant.index'))
            ->assertOk()
            ->assertSee(route('admin.assessment-admin.attendance.applicant.docx', $this->schedule1->id));

        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.attendance.assessor.index'))
            ->assertOk()
            ->assertSee(route('admin.assessment-admin.attendance.assessor.docx', $this->schedule1->id));

        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.assignment-letters.index'))
            ->assertOk()
            ->assertSee(route('admin.assessment-admin.assignment-letters.docx', $this->sa1->id));

        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.preparation.index'))
            ->assertOk()
            ->assertSee(route('admin.assessment-admin.preparation.docx', $this->schedule1->id));

        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.forms.index'))
            ->assertOk()
            ->assertSee(route('admin.assessment-admin.forms.docx', $this->observationExecutionInstrument->id));

        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.results.index'))
            ->assertOk()
            ->assertSee(route('admin.assessment-admin.results.docx', $this->result1->id));

        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.results.recap', ['schedule_id' => $this->schedule1->id]))
            ->assertOk()
            ->assertSee(route('admin.assessment-admin.results.recap-docx', ['schedule_id' => $this->schedule1->id]));

        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.recommendations.index'))
            ->assertOk()
            ->assertSee(route('admin.assessment-admin.recommendations.docx', $this->result1->id));

        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.decisions.index'))
            ->assertOk()
            ->assertSee(route('admin.assessment-admin.decisions.docx', $this->decision1->id));

        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.minutes.index'))
            ->assertOk()
            ->assertSee(route('admin.assessment-admin.minutes.docx', $minute->id));

        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.minutes.show', $minute->id))
            ->assertOk()
            ->assertSee(route('admin.assessment-admin.minutes.docx', $minute->id));
    }

    public function test_docx_permissions_scope_and_document_state_guards(): void
    {
        $minuteResponse = $this->actingAs($this->adminLsp)->post(route('admin.assessment-admin.minutes.store'), [
            'schedule_id' => $this->schedule1->id,
            'summary' => 'Ringkasan izin DOCX',
        ]);
        $minuteResponse->assertRedirect();
        /** @var AssessmentAdminMinute $minute */
        $minute = AssessmentAdminMinute::query()->orderByDesc('id')->firstOrFail();

        auth()->logout();
        $this->get(route('admin.assessment-admin.attendance.applicant.docx', $this->schedule1->id))
            ->assertRedirect(route('login'));

        $this->actingAs($this->direktur)
            ->get(route('admin.assessment-admin.decisions.docx', $this->decision1->id))
            ->assertForbidden();

        // Admin TUK tanpa izin modul terkait.
        foreach ([
            route('admin.assessment-admin.assignment-letters.docx', $this->sa1->id),
            route('admin.assessment-admin.forms.docx', $this->observationExecutionInstrument->id),
            route('admin.assessment-admin.recommendations.docx', $this->result1->id),
            route('admin.assessment-admin.decisions.docx', $this->decision1->id),
        ] as $url) {
            $this->actingAs($this->adminTuk)->get($url)->assertForbidden();
        }

        // Asesor tanpa izin berita acara dan keputusan.
        $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.minutes.docx', $minute->id))
            ->assertForbidden();
        $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.decisions.docx', $this->decision1->id))
            ->assertForbidden();

        // Scope TUK dan asesor lintas data.
        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.attendance.applicant.docx', $this->schedule2->id))
            ->assertNotFound();
        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.preparation.docx', $this->schedule2->id))
            ->assertNotFound();
        $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.recommendations.docx', $this->result2->id))
            ->assertNotFound();

        // Keputusan tidak printable tetap ditolak 422.
        foreach ([$this->decisionSuperseded, $this->decisionDraft] as $notPrintable) {
            $this->actingAs($this->adminLsp)
                ->get(route('admin.assessment-admin.decisions.docx', $notPrintable->id))
                ->assertStatus(422);
        }

        // Rekomendasi hasil draf ditolak 422.
        $this->result1->forceFill([
            'result_status' => AssessmentResultStatus::Draft,
            'submitted_at' => null,
        ])->save();
        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.recommendations.docx', $this->result1->id))
            ->assertStatus(422);
    }

    public function test_pdf_guaranteed_page_numbers_on_single_and_multi_page_documents(): void
    {
        $this->addAttendance($this->schedule1->id, $this->reg1->id, AttendanceStatus::Present, '08:05:00', '12:00:00');

        $singlePdf = $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.attendance.applicant.pdf', $this->schedule1->id));
        $this->assertPdf($singlePdf, 'daftar-hadir-asesi-JAD-001.pdf');
        $this->assertPdfHasGuaranteedPageNumbers($singlePdf);

        $rows = [];
        for ($i = 1; $i <= 160; $i++) {
            $rows[] = ['Baris '.$i, 'Data uji multi halaman nomor '.$i, 'Keterangan '.$i];
        }

        $response = app(PrintDocumentService::class)->pdf([
            'title' => 'Dokumen Uji Multi Halaman',
            'subtitle' => 'Verifikasi nomor halaman Dompdf',
            'blocks' => [[
                'type' => 'table',
                'title' => 'Tabel Panjang',
                'headers' => ['No', 'Uraian', 'Keterangan'],
                'rows' => $rows,
            ]],
            'signers' => [
                ['label' => 'Penyusun', 'name' => 'Admin LSP', 'title' => 'Admin'],
            ],
        ], 'dokumen-multi-halaman.pdf');

        $multi = new TestResponse($response);
        $this->assertPdf($multi, 'dokumen-multi-halaman.pdf');
        $pageCount = preg_match_all('/\/Type\s*\/Page(?![s\w])/', (string) $multi->getContent());
        $this->assertGreaterThan(1, $pageCount, 'Dokumen uji harus lebih dari satu halaman.');
        $this->assertPdfHasGuaranteedPageNumbers($multi);
    }
}
