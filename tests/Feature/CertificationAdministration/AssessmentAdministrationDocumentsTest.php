<?php

namespace Tests\Feature\CertificationAdministration;

use App\Enums\ApplicantProfileStatus;
use App\Enums\AssessmentResultStatus;
use App\Enums\AssessorAssignmentRole;
use App\Enums\AssessorAssignmentStatus;
use App\Enums\AttendanceStatus;
use App\Enums\EntityStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ScheduleApplicantStatus;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Models\AssessmentAdminPrintLog;
use App\Modules\CertificationAdministration\Services\AssessmentFormService;
use App\Modules\CertificationAdministration\Support\DocumentStatus;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\ScheduleAssessor;

final class AssessmentAdministrationDocumentsTest extends AssessmentAdminTestCase
{
    public function test_dashboard_shows_ten_real_postgresql_metrics_and_validated_filters(): void
    {
        $this->schedule1->forceFill(['assessment_date' => $this->today->toDateString()])->save();
        $this->addAttendance($this->schedule1->id, $this->reg1->id, AttendanceStatus::Present, '08:05:00', '12:00:00');

        // Pratinjau daftar hadir membuat draf dokumen administrasi yang belum dicetak.
        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.attendance.applicant.show', $this->schedule1->id))
            ->assertOk();

        $response = $this->actingAs($this->adminLsp)->get(route('admin.assessment-admin.dashboard'));

        $response->assertOk();
        $data = $response->viewData('data');
        $metrics = $data['metrics'];
        $expectedKeys = [
            'jadwal_hari_ini', 'jadwal_mendatang', 'asesi_terdaftar', 'asesi_hadir',
            'asesi_belum_konfirmasi', 'asesor_bertugas', 'berita_acara_belum_dibuat',
            'dokumen_belum_dicetak', 'dokumen_menunggu_review', 'dokumen_final',
        ];
        $this->assertSame($expectedKeys, array_keys($metrics));
        $this->assertSame(1, $metrics['jadwal_hari_ini']);
        $this->assertGreaterThanOrEqual(1, $metrics['asesi_terdaftar']);
        $this->assertGreaterThanOrEqual(1, $metrics['asesi_hadir']);
        $this->assertGreaterThanOrEqual(1, $metrics['asesor_bertugas']);
        $this->assertGreaterThanOrEqual(1, $metrics['berita_acara_belum_dibuat']);
        $this->assertGreaterThanOrEqual(1, $metrics['dokumen_belum_dicetak']);

        foreach ([
            'Jadwal Hari Ini', 'Jadwal Mendatang', 'Asesi Terdaftar', 'Asesi Hadir',
            'Asesi Belum Konfirmasi', 'Asesor Bertugas', 'Berita Acara Belum Dibuat',
            'Dokumen Belum Dicetak', 'Dokumen Menunggu Review', 'Dokumen Final',
        ] as $label) {
            $response->assertSee($label);
        }
        $response->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');
        $response->assertSee('tidak mengklaim format resmi BNSP');
        $response->assertSee('JAD-001');

        // Filter periode dan TUK memengaruhi metrik nyata.
        $filtered = $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.dashboard', ['tuk_id' => $this->tuk1->id]));
        $filtered->assertOk();
        $filteredMetrics = $filtered->viewData('data')['metrics'];
        $this->assertSame(1, $filteredMetrics['jadwal_hari_ini']);

        // Validasi tanggal, rentang terbalik, dan ID di luar scope.
        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.dashboard', ['date_from' => 'bukan-tanggal']))
            ->assertRedirect()
            ->assertSessionHasErrors('date_from');

        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.dashboard', ['date_from' => '2026-12-31', 'date_to' => '2026-12-01']))
            ->assertRedirect()
            ->assertSessionHasErrors('date_to');

        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.dashboard', ['tuk_id' => $this->tuk2->id]))
            ->assertRedirect()
            ->assertSessionHasErrors('tuk_id');
    }

    public function test_applicant_attendance_statuses_preview_print_and_private_pdf_pii_hashing(): void
    {
        $this->addAttendance($this->schedule1->id, $this->reg1->id, AttendanceStatus::Present, '08:05:00', '12:00:00', 'Tepat waktu');
        $this->addFreshParticipant($this->schedule1->id, 'Asesi Terlambat', '91', AttendanceStatus::Late, '08:45:00', null, 'Datang terlambat');
        $this->addFreshParticipant($this->schedule1->id, 'Asesi Tidak Hadir', '92', AttendanceStatus::Absent, null, null, 'Tanpa kabar');
        $this->addFreshParticipant($this->schedule1->id, 'Asesi Izin', '93', AttendanceStatus::Excused, null, null, 'Surat izin');
        $this->addFreshParticipant($this->schedule1->id, 'Asesi Belum Konfirmasi', '94');

        $preview = $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.attendance.applicant.show', $this->schedule1->id));
        $preview->assertOk();
        $preview->assertSee('DRAFT');
        $preview->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');
        $preview->assertSee('JAD-001');
        foreach ([
            'Asesi Satu', 'Asesi Terlambat', 'Asesi Tidak Hadir', 'Asesi Izin', 'Asesi Belum Konfirmasi',
            'Hadir', 'Terlambat', 'Tidak Hadir', 'Izin', 'Belum dikonfirmasi',
        ] as $text) {
            $preview->assertSee($text);
        }
        $summary = $preview->viewData('signers');
        $this->assertNotEmpty($summary);

        $print = $this->actingAs($this->adminTuk)
            ->withHeader('User-Agent', 'SIM-Test-Agent/1.0')
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->get(route('admin.assessment-admin.attendance.applicant.print', $this->schedule1->id));
        $print->assertOk();
        $print->assertSee('window.print()', false);

        /** @var AssessmentAdminDocument $document */
        $document = AssessmentAdminDocument::query()
            ->where('registry_key', 'attendance_applicant:schedule:'.$this->schedule1->id)
            ->firstOrFail();
        $this->assertSame(DocumentStatus::Final->value, $document->status);
        $this->assertNotNull($document->document_number);
        $this->assertStringStartsWith('DHA/KOM/', $document->document_number);
        $this->assertSame(1, $document->print_count);
        $this->assertNotNull($document->first_printed_at);
        $this->assertSame($this->adminTuk->id, $document->finalized_by);

        $pdf = $this->actingAs($this->adminTuk)
            ->withHeader('User-Agent', 'SIM-Test-Agent/1.0')
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->get(route('admin.assessment-admin.attendance.applicant.pdf', $this->schedule1->id));
        $this->assertPdf($pdf, 'daftar-hadir-asesi-JAD-001.pdf');

        $document->refresh();
        $this->assertSame(2, $document->print_count);
        $this->assertSame($document->document_number, $document->document_number);

        /** @var AssessmentAdminPrintLog $log */
        $log = AssessmentAdminPrintLog::query()
            ->where('assessment_admin_document_id', $document->id)
            ->orderByDesc('id')
            ->firstOrFail();
        $this->assertSame('pdf', $log->format);
        $this->assertSame('pdf', $log->action);
        $this->assertSame(hash('sha256', '203.0.113.9'), $log->ip_address);
        $this->assertSame(substr(hash('sha256', 'SIM-Test-Agent/1.0'), 0, 64), $log->user_agent);
        $this->assertNotSame('203.0.113.9', $log->ip_address);
        $this->assertNotSame('SIM-Test-Agent/1.0', $log->user_agent);
        $this->assertSame(2, AssessmentAdminPrintLog::query()->where('assessment_admin_document_id', $document->id)->count());

        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.attendance.applicant.show', $this->schedule2->id))
            ->assertNotFound();
    }

    public function test_assessor_attendance_only_includes_valid_assignments_and_scopes(): void
    {
        $show = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.attendance.assessor.show', $this->schedule1->id));
        $show->assertOk();
        $show->assertSee('Asesor Satu');
        $show->assertSee('SASG-001');
        $show->assertDontSee('Asesor Dua');
        $show->assertDontSee('SASG-002');

        // Penugasan batal pada jadwal sendiri juga tidak pernah masuk daftar hadir asesor.
        $this->make(ScheduleAssessor::class, [
            'assignment_number' => 'SASG-CANCELLED-1',
            'assessment_schedule_id' => $this->schedule1->id,
            'assessor_id' => $this->assessor2->id,
            'role' => AssessorAssignmentRole::MemberAssessor,
            'status' => AssessorAssignmentStatus::Cancelled,
            'assigned_at' => $this->ts(2, 9),
            'cancelled_at' => $this->ts(1),
            'cancellation_reason' => 'Uji pembatalan',
            'created_at' => $this->ts(2),
            'updated_at' => $this->ts(1),
        ]);

        $again = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.attendance.assessor.show', $this->schedule1->id));
        $again->assertOk();
        $again->assertSee('Asesor Satu');
        $again->assertDontSee('Asesor Dua');
        $again->assertDontSee('SASG-CANCELLED-1');

        $empty = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.attendance.assessor.show', $this->schedule2->id));
        $empty->assertOk();
        $empty->assertDontSee('Asesor Dua');
        $empty->assertDontSee('SASG-002');
        $empty->assertSee('Belum ada data');

        $pdf = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.attendance.assessor.pdf', $this->schedule1->id));
        $this->assertPdf($pdf, 'daftar-hadir-asesor-JAD-001.pdf');

        $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.attendance.assessor.show', $this->schedule1->id))
            ->assertOk();
        $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.attendance.assessor.show', $this->schedule2->id))
            ->assertNotFound();
    }

    public function test_assignment_letters_only_for_valid_assignments_and_own_assessor(): void
    {
        $index = $this->actingAs($this->adminLsp)->get(route('admin.assessment-admin.assignment-letters.index'));
        $index->assertOk();
        $index->assertSee('SASG-001');
        $index->assertSee('Asesor Satu');
        $index->assertDontSee('SASG-002');
        $this->assertSame([$this->sa1->id], collect($index->viewData('assignments')->items())->pluck('id')->all());

        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.assignment-letters.show', $this->sa2->id))
            ->assertNotFound();
        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.assignment-letters.pdf', $this->sa2->id))
            ->assertNotFound();

        $show = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.assignment-letters.show', $this->sa1->id));
        $show->assertOk();
        $show->assertSee('Asesor Satu');
        $show->assertSee('SASG-001');
        $show->assertSee('SURAT TUGAS ASESOR');
        $show->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');
        $show->assertSee('DRAFT');

        $pdf = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.assignment-letters.pdf', $this->sa1->id));
        $this->assertPdf($pdf, 'surat-tugas-SASG-001.pdf');

        // Admin TUK tidak berwenang atas surat tugas asesor.
        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.assignment-letters.show', $this->sa1->id))
            ->assertForbidden();

        $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.assignment-letters.index'))
            ->assertOk()
            ->assertSee('SASG-001')
            ->assertDontSee('SASG-002');
        $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.assignment-letters.show', $this->sa1->id))
            ->assertOk();
        $this->actingAs($this->asesor2User)
            ->get(route('admin.assessment-admin.assignment-letters.show', $this->sa1->id))
            ->assertNotFound();

        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.assignment-letters.show', $this->sa2->id))
            ->assertForbidden();
    }

    public function test_preparation_document_sections_a_to_i_and_scope(): void
    {
        $show = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.preparation.show', $this->schedule1->id));
        $show->assertOk();
        $show->assertSee('DOKUMEN PERSIAPAN ASESMEN');
        $show->assertSee('DRAFT');
        $show->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');

        $titles = [
            'A. Identitas Jadwal dan Penyelenggara',
            'B. Peserta dan Kelengkapan Administrasi',
            'C. Ringkasan Kelengkapan Administrasi',
            'D. Distribusi Peserta per Mitra',
            'E. Asesor Bertugas (Penugasan Valid)',
            'F. Unit Kompetensi, Elemen, dan Kriteria Unjuk Kerja',
            'G. Kesiapan TUK dan Fasilitas',
            'H. Instrumen Asesmen Aktif',
            'I. Snapshot Instrumen Pelaksanaan',
        ];
        $blocks = $show->viewData('blocks');
        $this->assertSame($titles, array_slice(array_column($blocks, 'title'), 0, 9));
        foreach ($titles as $title) {
            $show->assertSee($title);
        }

        // Isi nyata dari data Sprint 15-19.
        $show->assertSee('JAD-001');
        $show->assertSee('Asesi Satu');
        $show->assertSee('Asesor Satu');
        $show->assertSee('KUK-001');
        $show->assertSee('Ruang Uji');
        $show->assertSee('INS-OBS-001');
        $show->assertDontSee('Asesor Dua');
        $show->assertDontSee('SASG-002');

        $pdf = $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.preparation.pdf', $this->schedule1->id));
        $this->assertPdf($pdf, 'dokumen-persiapan-JAD-001.pdf');

        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.preparation.show', $this->schedule2->id))
            ->assertNotFound();
        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.preparation.index', ['tuk_id' => $this->tuk2->id]))
            ->assertRedirect()
            ->assertSessionHasErrors('tuk_id');

        $index = $this->actingAs($this->adminTuk)->get(route('admin.assessment-admin.preparation.index'));
        $index->assertOk();
        $index->assertSee('JAD-001');
        $index->assertDontSee('JAD-002');
    }

    public function test_eleven_assessment_forms_render_snapshot_questions_and_answers(): void
    {
        $formService = app(AssessmentFormService::class);
        $this->assertSame([
            'mapa_01', 'mapa_02', 'observation', 'interview', 'demonstration',
            'written_test', 'practical_test', 'portfolio', 'product_review',
            'case_study', 'other',
        ], array_keys($formService->formTypes()));
        $this->assertCount(11, $formService->formTypes());

        $index = $this->actingAs($this->adminLsp)->get(route('admin.assessment-admin.forms.index'));
        $index->assertOk();
        $index->assertSee('Instrumen Observasi Uji');
        $index->assertSee('Instrumen Wawancara Uji');
        $index->assertSee('Instrumen Wawancara Scope Lain');
        $index->assertSee('Formulir Observasi');
        $index->assertSee('Formulir Wawancara');

        $filtered = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.forms.index', ['form_type' => 'observation']));
        $filtered->assertOk();
        $filtered->assertSee('Instrumen Observasi Uji');
        $filtered->assertDontSee('Instrumen Wawancara Uji');
        $filtered->assertDontSee('Instrumen Wawancara Scope Lain');

        $observed = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.forms.show', $this->observationExecutionInstrument->id));
        $observed->assertOk();
        $observed->assertSee('Jenis Formulir');
        $observed->assertSee('Formulir Observasi');
        $observed->assertSee('Bagian 1: Langkah Observasi');
        $observed->assertSee('OBS-01');
        $observed->assertSee('Jelaskan langkah observasi utama');
        $observed->assertSee('Jawaban lengkap uji');
        $observed->assertSee('OBS-02');
        $observed->assertSee('Belum diisi');
        $observed->assertSee('DRAFT');
        $observed->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');

        $pending = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.forms.show', $this->interviewExecutionInstrument->id));
        $pending->assertOk();
        $pending->assertSee('Formulir Wawancara');
        $pending->assertSee('Jelaskan pengalaman kerja yang relevan');
        $pending->assertSee('Belum diisi');
        $pending->assertSee('Belum lengkap');

        $other = $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.forms.show', $this->otherInterviewExecutionInstrument->id));
        $other->assertNotFound();
        $observedByAssessor = $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.forms.show', $this->observationExecutionInstrument->id));
        $observedByAssessor->assertOk();

        $pdf = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.forms.pdf', $this->observationExecutionInstrument->id));
        $this->assertPdf($pdf, 'formulir-observation-ASE-001.pdf');
    }

    public function test_assessment_results_and_recap_never_mix_apl02_self_assessment(): void
    {
        $show = $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.results.show', $this->result1->id));
        $show->assertOk();
        $show->assertSee('LAPORAN HASIL ASESMEN');
        $show->assertSee('RES-001');
        $show->assertSee('KUK-001');
        $show->assertSee('Kriteria Unjuk Kerja Uji');
        $show->assertSee('Justifikasi uji');
        $show->assertSee('bukan dari penilaian mandiri APL-02');
        $show->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');
        $show->assertSee('DRAFT');

        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.results.show', $this->result2->id))
            ->assertNotFound();

        $showOther = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.results.show', $this->result2->id));
        $showOther->assertOk();
        $showOther->assertSee('RES-002');
        $showOther->assertSee('bukan dari penilaian mandiri APL-02');

        $pdf = $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.results.pdf', $this->result1->id));
        $this->assertPdf($pdf, 'hasil-asesmen-RES-001.pdf');

        $recapSchedule = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.results.recap', ['schedule_id' => $this->schedule1->id]));
        $recapSchedule->assertOk();
        $this->assertSame(['RES-001'], array_column($recapSchedule->viewData('rows'), 'result_number'));
        $recapSchedule->assertSee('Rekapitulasi Hasil Asesmen');
        $recapSchedule->assertSee('Hasil bersifat internal LSP Komsindo');

        $recapTuk = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.results.recap', ['tuk_id' => $this->tuk2->id]));
        $recapTuk->assertOk();
        $this->assertSame(['RES-002'], array_column($recapTuk->viewData('rows'), 'result_number'));

        $recapScheme = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.results.recap', ['scheme_id' => $this->scheme1->id]));
        $recapScheme->assertOk();
        $this->assertSame(['RES-001'], array_column($recapScheme->viewData('rows'), 'result_number'));

        $recapOwn = $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.results.recap'));
        $recapOwn->assertOk();
        $this->assertSame(['RES-001'], array_column($recapOwn->viewData('rows'), 'result_number'));

        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.results.recap', ['tuk_id' => $this->tuk2->id]))
            ->assertRedirect()
            ->assertSessionHasErrors('tuk_id');

        $recapPdf = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.results.recap-pdf', ['schedule_id' => $this->schedule1->id]));
        $this->assertPdf($recapPdf, 'rekap-hasil-asesmen.pdf');
    }

    public function test_recommendations_only_for_submitted_results_and_scope(): void
    {
        $index = $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.recommendations.index'));
        $index->assertOk();
        $index->assertSee('RES-001');
        $index->assertDontSee('RES-002');

        $show = $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.recommendations.show', $this->result1->id));
        $show->assertOk();
        $show->assertSee('REKOMENDASI ASESOR');
        $show->assertSee('RES-001');
        $show->assertSee('Rekomendasi Resmi Asesor');
        $show->assertSee('bukan keputusan sertifikasi final');
        $show->assertSee('tidak dapat diubah oleh Admin TUK');
        $show->assertSee('DRAFT');
        $show->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');

        // Admin TUK tidak memiliki izin modul rekomendasi; asesor lintas scope 404.
        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.recommendations.show', $this->result1->id))
            ->assertForbidden();
        $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.recommendations.show', $this->result2->id))
            ->assertNotFound();

        $pdf = $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.recommendations.pdf', $this->result1->id));
        $this->assertPdf($pdf, 'rekomendasi-asesor-RES-001.pdf');

        // Hasil yang belum terajukan resmi ditolak 422 dan tidak tampil di daftar.
        $this->result1->forceFill([
            'result_status' => AssessmentResultStatus::Draft,
            'submitted_at' => null,
        ])->save();

        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.recommendations.show', $this->result1->id))
            ->assertStatus(422);
        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.recommendations.print', $this->result1->id))
            ->assertStatus(422);
        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.recommendations.index'))
            ->assertOk()
            ->assertDontSee('RES-001')
            ->assertSee('RES-002');
    }

    public function test_certification_decisions_only_final_ratified_current_and_scope(): void
    {
        foreach ([$this->decision1, $this->decision2] as $decision) {
            $show = $this->actingAs($this->adminLsp)
                ->get(route('admin.assessment-admin.decisions.show', $decision->id));
            $show->assertOk();
            $show->assertSee('KEPUTUSAN SERTIFIKASI');
            $show->assertSee($decision->decision_number);
            $show->assertSee('Keputusan Final dan Diratifikasi');
            $show->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');
            $show->assertSee('DRAFT');
        }

        // Admin TUK tidak berwenang atas keputusan sertifikasi.
        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.decisions.show', $this->decision1->id))
            ->assertForbidden();
        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.decisions.index'))
            ->assertForbidden();

        foreach ([$this->decisionSuperseded, $this->decisionDraft] as $notPrintable) {
            $this->actingAs($this->adminLsp)
                ->get(route('admin.assessment-admin.decisions.show', $notPrintable->id))
                ->assertStatus(422);
            $this->actingAs($this->adminLsp)
                ->get(route('admin.assessment-admin.decisions.pdf', $notPrintable->id))
                ->assertStatus(422);
        }

        $pdf = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.decisions.pdf', $this->decision1->id));
        $this->assertPdf($pdf, 'keputusan-sertifikasi-KEP-001.pdf');

        $index = $this->actingAs($this->adminLsp)->get(route('admin.assessment-admin.decisions.index'));
        $index->assertOk();
        $index->assertSee('KEP-001');
        $index->assertSee('KEP-002');
        $index->assertSee('KEP-004');
        $index->assertSee('Belum final/diratifikasi');
    }

    public function test_document_registry_recap_and_print_history_are_scoped_and_audited(): void
    {
        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.attendance.applicant.print', $this->schedule1->id))
            ->assertOk();
        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.assignment-letters.print', $this->sa1->id))
            ->assertOk();
        $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.preparation.print', $this->schedule2->id))
            ->assertOk();

        $ownDocument = AssessmentAdminDocument::query()
            ->where('registry_key', 'attendance_applicant:schedule:'.$this->schedule1->id)
            ->firstOrFail();
        $otherDocument = AssessmentAdminDocument::query()
            ->where('registry_key', 'preparation:schedule:'.$this->schedule2->id)
            ->firstOrFail();

        $this->assertSame(DocumentStatus::Final->value, $ownDocument->status);
        $this->assertSame(DocumentStatus::Final->value, $otherDocument->status);
        $this->assertSame(3, AssessmentAdminDocument::query()->where('print_count', '>=', 1)->count());

        $index = $this->actingAs($this->adminLsp)->get(route('admin.assessment-admin.documents.index'));
        $index->assertOk();
        $this->assertGreaterThanOrEqual(3, $index->viewData('documents')->total());
        $index->assertSee('Daftar Hadir Asesi - JAD-001');
        $index->assertSee('Dokumen Persiapan Asesmen - JAD-002');
        $index->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');

        $filtered = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.documents.index', ['document_type' => 'preparation']));
        $filtered->assertOk();
        $this->assertSame(1, $filtered->viewData('documents')->total());

        $recap = $this->actingAs($this->adminLsp)->get(route('admin.assessment-admin.documents.recap'));
        $recap->assertOk();
        $byType = $recap->viewData('byType');
        $this->assertGreaterThanOrEqual(1, (int) ($byType['attendance_applicant'] ?? 0));
        $this->assertGreaterThanOrEqual(1, (int) ($byType['assignment_letter'] ?? 0));
        $this->assertGreaterThanOrEqual(1, (int) ($byType['preparation'] ?? 0));
        $this->assertSame(3, $recap->viewData('total'));
        $recap->assertSee('Rekapitulasi Dokumen Administrasi');

        $detail = $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.documents.show', $ownDocument->id));
        $detail->assertOk();
        $detail->assertSee($ownDocument->document_number);
        $detail->assertSee('DOKUMEN INTERNAL LSP KOMSINDO');
        $this->assertGreaterThanOrEqual(3, $detail->viewData('histories')->count());
        $this->assertGreaterThanOrEqual(1, $detail->viewData('printLogs')->count());

        $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.documents.show', $otherDocument->id))
            ->assertNotFound();
        $this->actingAs($this->asesor1User)
            ->get(route('admin.assessment-admin.documents.show', $otherDocument->id))
            ->assertNotFound();

        $history = $this->actingAs($this->adminLsp)->get(route('admin.assessment-admin.print-history.index'));
        $history->assertOk();
        $this->assertGreaterThanOrEqual(3, $history->viewData('logs')->total());
        $history->assertSee($ownDocument->document_number);

        $historyPreparation = $this->actingAs($this->adminLsp)
            ->get(route('admin.assessment-admin.print-history.index', ['document_type' => 'preparation']));
        $historyPreparation->assertOk();
        $this->assertSame(1, $historyPreparation->viewData('logs')->total());

        $historyOtherTuk = $this->actingAs($this->adminTuk)
            ->get(route('admin.assessment-admin.print-history.index', ['document_type' => 'preparation']));
        $historyOtherTuk->assertOk();
        $this->assertSame(0, $historyOtherTuk->viewData('logs')->total());

        $logs = AssessmentAdminPrintLog::query()->get();
        $this->assertTrue($logs->every(fn (AssessmentAdminPrintLog $log): bool => $log->printed_by !== null && $log->created_at !== null));
        $this->assertTrue($logs->every(fn (AssessmentAdminPrintLog $log): bool => $log->ip_address === null || strlen($log->ip_address) === 64));
    }

    private function addFreshParticipant(
        int $scheduleId,
        string $name,
        string $suffix,
        ?AttendanceStatus $status = null,
        ?string $checkIn = null,
        ?string $checkOut = null,
        ?string $notes = null,
    ): Registration {
        /** @var Applicant $applicant */
        $applicant = $this->make(Applicant::class, [
            'applicant_number' => 'APP-T'.$suffix,
            'user_id' => null,
            'nik' => '3201010101019'.$suffix,
            'name' => $name,
            'email' => 'asesi'.$suffix.'@example.test',
            'phone' => '0812000090'.$suffix,
            'education_level' => 'SMA',
            'occupation' => 'Teknisi',
            'status' => EntityStatus::Active,
            'profile_status' => ApplicantProfileStatus::Verified,
            'is_active' => true,
            'created_at' => $this->ts(1),
            'updated_at' => $this->ts(1),
        ]);

        /** @var Registration $registration */
        $registration = $this->make(Registration::class, [
            'registration_number' => 'REG-T'.$suffix,
            'applicant_id' => $applicant->id,
            'mitra_id' => $this->mitra1->id,
            'scheme_id' => $this->scheme1->id,
            'scheme_version_id' => $this->schemeVersion1->id,
            'tuk_id' => $this->tuk1->id,
            'status' => RegistrationStatus::Verified,
            'registered_at' => $this->ts(1),
            'created_at' => $this->ts(1),
            'updated_at' => $this->ts(1),
        ]);

        $this->addScheduleApplicant($scheduleId, $registration->id, $applicant->id, ScheduleApplicantStatus::Confirmed);

        if ($status !== null) {
            $this->addAttendance($scheduleId, $registration->id, $status, $checkIn, $checkOut, $notes);
        }

        return $registration;
    }
}
