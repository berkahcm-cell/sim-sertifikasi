<?php

namespace Tests\Feature\WhatsAppNotification;

use App\Enums\Apl02Status;
use App\Enums\AssessmentResultStatus;
use App\Enums\AssessorAssignmentRole;
use App\Enums\AssessorAssignmentStatus;
use App\Enums\AssessorRecommendationStatus;
use App\Enums\AssessmentStatus;
use App\Enums\CertificateStatus;
use App\Enums\CertificationDecisionStatus;
use App\Enums\FormStatus;
use App\Enums\ScheduleApplicantStatus;
use App\Enums\ScheduleStatus;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\WhatsAppNotification\Services\CertificationProgressService;

class CertificationProgressTest extends WhatsAppNotificationTestCase
{
    public function test_progress_contains_exactly_ten_required_steps_with_actual_labels(): void
    {
        $data = $this->registration();
        $progress = app(CertificationProgressService::class)->evaluate($data['registration']);

        $this->assertSame([
            'Pendaftaran',
            'APL-01',
            'Verifikasi administrasi',
            'APL-02',
            'Penjadwalan',
            'Penugasan asesor',
            'Pelaksanaan asesmen',
            'Rekomendasi asesor',
            'Keputusan sertifikasi',
            'Penerbitan sertifikat',
        ], array_column($progress['items'], 'label'));

        $this->assertSame(10, $progress['total']);
        $this->assertSame(array_keys(CertificationProgressService::STEPS), array_column($progress['items'], 'key'));
        $this->assertSame(20, $progress['percent']);
        $this->assertSame('APL-01', $progress['current_step']);
    }

    public function test_fresh_registration_has_pending_indicators_without_invented_data(): void
    {
        $data = $this->registration([
            'status' => \App\Enums\RegistrationStatus::Draft,
            'submitted_at' => null,
            'verified_at' => null,
        ]);
        $progress = app(CertificationProgressService::class)->evaluate($data['registration']);
        $items = collect($progress['items'])->keyBy('key');

        $this->assertSame('pending', $items['pendaftaran']['status']);
        $this->assertSame('pending', $items['apl01']['status']);
        $this->assertSame('pending', $items['apl02']['status']);
        $this->assertSame('pending', $items['penjadwalan']['status']);
        $this->assertSame('pending', $items['penugasan_asesor']['status']);
        $this->assertSame('pending', $items['pelaksanaan_asesmen']['status']);
        $this->assertSame('pending', $items['rekomendasi_asesor']['status']);
        $this->assertSame('pending', $items['keputusan_sertifikasi']['status']);
        $this->assertSame('pending', $items['penerbitan_sertifikat']['status']);
        $this->assertSame('Belum ada', $progress['context']['status_keputusan']);
        $this->assertSame('-', $progress['context']['nomor_sertifikat']);
        $this->assertSame('-', $progress['context']['tanggal_uji']);
    }

    public function test_apl02_accepted_and_assessor_recommendation_do_not_count_as_final_competent_decision(): void
    {
        $data = $this->registration();
        $registration = $data['registration'];

        Apl01Form::factory()->create([
            'registration_id' => $registration->id,
            'status' => FormStatus::Verified,
            'form_number' => 'APL01-001',
            'submitted_at' => now(),
            'reviewed_at' => now(),
        ]);

        Apl02Form::factory()->create([
            'registration_id' => $registration->id,
            'status' => Apl02Status::Accepted,
            'form_number' => 'APL02-001',
            'submitted_at' => now(),
            'reviewed_at' => now(),
        ]);

        $assessment = Assessment::factory()->create([
            'registration_id' => $registration->id,
            'status' => AssessmentStatus::Completed,
            'started_at' => now(),
            'submitted_at' => now(),
        ]);

        AssessmentResult::query()->create([
            'assessment_id' => $assessment->id,
            'assessment_execution_id' => $assessment->id,
            'result_number' => 'HAS-001',
            'registration_id' => $registration->id,
            'result_status' => AssessmentResultStatus::Submitted,
            'assessor_recommendation' => AssessorRecommendationStatus::Competent,
            'submitted_at' => now(),
            'version_number' => 1,
        ]);

        $progress = app(CertificationProgressService::class)->evaluate($registration->fresh());
        $items = collect($progress['items'])->keyBy('key');

        $this->assertSame('completed', $items['apl02']['status']);
        $this->assertSame('completed', $items['pelaksanaan_asesmen']['status']);
        $this->assertSame('completed', $items['rekomendasi_asesor']['status']);

        // APL-02 dan rekomendasi asesor tidak boleh dianggap keputusan final.
        $this->assertSame('pending', $items['keputusan_sertifikasi']['status']);
        $this->assertSame('Belum ada keputusan', $items['keputusan_sertifikasi']['status_label']);
        $this->assertSame('pending', $items['penerbitan_sertifikat']['status']);
        $this->assertSame('Belum ada', $progress['context']['status_keputusan']);
        $this->assertStringContainsString('bukan keputusan', strtolower($items['apl02']['detail']));
        $this->assertStringContainsString('bukan keputusan sertifikasi final', strtolower($items['rekomendasi_asesor']['detail']));
        $this->assertStringContainsString('Rekomendasi: Kompeten (K)', $progress['context']['status_asesmen']);
    }

    public function test_complete_actual_data_marks_all_steps_completed_and_populates_placeholders(): void
    {
        $data = $this->registration([
            'registration_number' => 'REG-WA-FULL',
            'status' => \App\Enums\RegistrationStatus::Verified,
        ], [
            'name' => 'Rina Wijaya',
        ]);
        $registration = $data['registration'];
        $admin = $this->adminLsp();
        $assessorData = $this->assessor();

        Apl01Form::factory()->create([
            'registration_id' => $registration->id,
            'status' => FormStatus::Verified,
            'form_number' => 'APL01-FULL',
            'submitted_at' => now()->subDays(5),
            'reviewed_at' => now()->subDays(4),
        ]);

        Apl02Form::factory()->create([
            'registration_id' => $registration->id,
            'status' => Apl02Status::Accepted,
            'form_number' => 'APL02-FULL',
            'submitted_at' => now()->subDays(3),
            'reviewed_at' => now()->subDays(3),
        ]);

        $schedule = AssessmentSchedule::create([
            'schedule_number' => 'JAD-WA-FULL',
            'scheme_id' => $data['scheme']->id,
            'mitra_id' => $data['mitra']->id,
            'tuk_id' => $data['tuk']->id,
            'title' => 'Jadwal Uji Lengkap',
            'assessment_date' => '2027-01-15',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'location_name' => 'Ruang Uji Utama',
            'location' => 'Jl. Uji No. 1',
            'participant_capacity' => 10,
            'participant_count' => 1,
            'status' => ScheduleStatus::Completed,
            'scheme_name_snapshot' => $data['scheme']->name,
            'tuk_name_snapshot' => $data['tuk']->name,
            'created_by' => $admin->id,
        ]);

        ScheduleApplicant::create([
            'assessment_schedule_id' => $schedule->id,
            'registration_id' => $registration->id,
            'applicant_id' => $data['applicant']->id,
            'status' => ScheduleApplicantStatus::Completed,
            'registered_at' => now()->subDays(2),
        ]);

        ScheduleAssessor::create([
            'assignment_number' => 'TGS-WA-FULL',
            'assessment_schedule_id' => $schedule->id,
            'assessor_id' => $assessorData['assessor']->id,
            'role' => AssessorAssignmentRole::LeadAssessor,
            'status' => AssessorAssignmentStatus::Completed,
            'assigned_at' => now()->subDays(2),
            'assigned_by' => $admin->id,
        ]);

        $assessment = Assessment::factory()->create([
            'registration_id' => $registration->id,
            'assessment_schedule_id' => $schedule->id,
            'assessor_id' => $assessorData['assessor']->id,
            'lead_assessor_id' => $assessorData['assessor']->id,
            'status' => AssessmentStatus::Completed,
            'started_at' => now()->subDay(),
            'submitted_at' => now()->subDay(),
            'closed_at' => now()->subDay(),
        ]);

        AssessmentResult::query()->create([
            'assessment_id' => $assessment->id,
            'assessment_execution_id' => $assessment->id,
            'result_number' => 'HAS-FULL',
            'registration_id' => $registration->id,
            'lead_assessor_id' => $assessorData['assessor']->id,
            'result_status' => AssessmentResultStatus::Submitted,
            'assessor_recommendation' => AssessorRecommendationStatus::Competent,
            'submitted_at' => now()->subDay(),
            'version_number' => 1,
        ]);

        $decision = CertificationDecision::query()->create([
            'registration_id' => $registration->id,
            'assessment_id' => $assessment->id,
            'decision_number' => 'KEP-FULL-001',
            'decision_status' => CertificationDecisionStatus::Competent,
            'decided_at' => now(),
            'is_current' => true,
        ]);

        Certificate::query()->create([
            'certificate_number' => 'CERT-FULL-001',
            'certification_decision_id' => $decision->id,
            'registration_id' => $registration->id,
            'applicant_id' => $data['applicant']->id,
            'scheme_id' => $data['scheme']->id,
            'status' => CertificateStatus::Issued,
            'issued_at' => now(),
            'valid_from' => now()->toDateString(),
            'valid_until' => now()->addYears(3)->toDateString(),
            'verification_code' => 'VER-FULL-001',
            'verification_token' => str_repeat('a', 48),
            'verification_url' => 'https://example.test/verify/'.str_repeat('a', 48),
        ]);

        $progress = app(CertificationProgressService::class)->evaluate($registration->fresh());
        $items = collect($progress['items'])->keyBy('key');

        foreach ($items as $key => $item) {
            $this->assertSame('completed', $item['status'], "Tahap {$key} seharusnya selesai.");
        }

        $this->assertSame(10, $progress['completed']);
        $this->assertSame(100, $progress['percent']);
        $this->assertSame('Selesai', $progress['current_step']);

        $context = $progress['context'];
        $this->assertSame('Rina Wijaya', $context['nama_asesi']);
        $this->assertSame('REG-WA-FULL', $context['nomor_pendaftaran']);
        $this->assertSame('Skema Uji WhatsApp', $context['nama_skema']);
        $this->assertSame('Mitra Uji WhatsApp', $context['nama_mitra']);
        $this->assertSame('TUK Uji WhatsApp', $context['nama_tuk']);
        $this->assertSame('15-01-2027', $context['tanggal_uji']);
        $this->assertSame('08:00 - 12:00', $context['waktu_uji']);
        $this->assertSame('Ruang Uji Utama', $context['lokasi_uji']);
        $this->assertStringContainsString('Asesor Profil DB', $context['nama_asesor']);
        $this->assertSame('Skema Uji WhatsApp', $context['nama_skema']);
        $this->assertSame('Kompeten', $context['status_keputusan']);
        $this->assertSame('CERT-FULL-001', $context['nomor_sertifikat']);
        $this->assertSame('Terverifikasi', $context['status_aplikasi']);
        $this->assertSame('Terverifikasi', $context['status_apl01']);
        $this->assertSame('Diterima Administratif', $context['status_apl02']);
    }

    public function test_not_yet_competent_decision_completes_decision_step_but_not_certificate(): void
    {
        $data = $this->registration();
        $registration = $data['registration'];

        CertificationDecision::query()->create([
            'registration_id' => $registration->id,
            'decision_number' => 'KEP-BK-001',
            'decision_status' => CertificationDecisionStatus::NotYetCompetent,
            'decided_at' => now(),
            'is_current' => true,
        ]);

        $progress = app(CertificationProgressService::class)->evaluate($registration->fresh());
        $items = collect($progress['items'])->keyBy('key');

        $this->assertSame('completed', $items['keputusan_sertifikasi']['status']);
        $this->assertSame('Belum Kompeten', $progress['context']['status_keputusan']);
        $this->assertSame('pending', $items['penerbitan_sertifikat']['status']);
        $this->assertSame('-', $progress['context']['nomor_sertifikat']);
    }

    public function test_progress_page_renders_actual_progress_and_placeholder_values(): void
    {
        $admin = $this->adminLsp();
        $data = $this->registration([], ['name' => 'Asesi Halaman Progress']);

        $this->actingAs($admin)
            ->get(route('whatsapp.progress.index'))
            ->assertOk()
            ->assertSee('Progress Sertifikasi')
            ->assertSee('Asesi Halaman Progress');

        $this->actingAs($admin)
            ->get(route('whatsapp.progress.show', $data['registration']))
            ->assertOk()
            ->assertSee('Asesi Halaman Progress')
            ->assertSee('Data Placeholder Aktual')
            ->assertSee('Keputusan sertifikasi');
    }

    public function test_registration_detail_shows_progress_card_for_whatsapp_viewers(): void
    {
        $admin = $this->adminLsp();
        $data = $this->registration([], ['name' => 'Asesi Detail Registrasi']);

        $this->actingAs($admin)
            ->get(route('registrations.show', $data['registration']))
            ->assertOk()
            ->assertSee('Progress Sertifikasi')
            ->assertSee('Tahap berjalan');
    }
}
