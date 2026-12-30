<?php

namespace Database\Seeders;

use App\Enums\Apl02Status;
use App\Enums\ApplicantProfileStatus;
use App\Enums\AssessmentDocumentationStatus;
use App\Enums\AssessmentResultStatus;
use App\Enums\AssessmentStatus;
use App\Enums\AssessorAssignmentRole;
use App\Enums\AssessorAssignmentStatus;
use App\Enums\AssessorRecommendationStatus;
use App\Enums\AssessorStatus;
use App\Enums\AttendanceStatus;
use App\Enums\CertificateStatus;
use App\Enums\CertificationDecisionStatus;
use App\Enums\CompetencyResult;
use App\Enums\EntityStatus;
use App\Enums\FormStatus;
use App\Enums\MitraStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ScheduleApplicantStatus;
use App\Enums\ScheduleStatus;
use App\Enums\TukStatus;
use App\Enums\UserRole;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalChecklistService;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalDocumentWorkflowService;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalReportPackageService;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentType;
use App\Modules\PhysicalCertificationAdministration\Support\PackageType;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\AttendanceRecord;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Models\SchemeVersion;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorScheme;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Seeder data pengembangan untuk kegiatan sertifikasi lengkap (DEV).
 *
 * Mencakup master data pendukung, pengguna demo, asesi, pendaftaran, APL,
 * jadwal selesai + hasil/keputusan/sertifikat, jadwal mendatang, serta
 * dokumen administrasi & pelaporan fisik (11 dokumen final, checklist, dua
 * paket laporan final, dokumentasi, dan riwayat cetak) pada database lokal.
 *
 * Aman untuk dijalankan ulang: bila jadwal seed utama sudah ada, seeder
 * berhenti tanpa membuat duplikat. Tidak boleh dijalankan di produksi.
 */
class CertificationActivityDemoSeeder extends Seeder
{
    private const MAIN_SCHEDULE_NUMBER = 'JAD-DEV-SEED-001';

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('CertificationActivityDemoSeeder hanya untuk lingkungan pengembangan.');
        }

        if (AssessmentSchedule::query()->where('schedule_number', self::MAIN_SCHEDULE_NUMBER)->exists()) {
            $this->command?->warn('Data kegiatan sertifikasi demo sudah ada ('.self::MAIN_SCHEDULE_NUMBER.'). Seeder dilewati.');

            return;
        }

        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $ts = static fn (int $daysFromToday, int $hour = 10, int $minute = 0): CarbonImmutable => $today->addDays($daysFromToday)->setTime($hour, $minute, 0);
        $date = static fn (int $daysFromToday): string => $today->addDays($daysFromToday)->toDateString();

        DB::transaction(function () use ($today, $ts, $date): void {
            $superadmin = User::query()->role(UserRole::Superadmin->value)->first()
                ?? User::factory()->withRole(UserRole::Superadmin)->create([
                    'name' => 'Superadmin LSP',
                    'email' => 'superadmin@simserti.test',
                ]);

            $adminLsp = $this->ensureUser('admin.lsp@simserti.test', 'Admin LSP Demo', UserRole::AdminLsp);
            $direktur = $this->ensureUser('direktur@simserti.test', 'Direktur LSP Demo', UserRole::Direktur);

            // Master data: pakai data aktif yang sudah ada, atau buat data DEV.
            $mitra = Mitra::query()->where('code', 'MTR-DEV-001')->first()
                ?? Mitra::query()->where('status', MitraStatus::Active)->first()
                ?? Mitra::create([
                    'code' => 'MTR-DEV-001',
                    'name' => 'Mitra Demo Nusantara (DEV)',
                    'status' => MitraStatus::Active,
                    'cooperation_started_at' => $date(-180),
                    'is_active' => true,
                    'notes' => 'DATA PENGEMBANGAN - bukan data nyata.',
                ]);

            $tuk = Tuk::query()->where('mitra_id', $mitra->id)->first()
                ?? Tuk::create([
                    'mitra_id' => $mitra->id,
                    'code' => 'TUK-DEV-001',
                    'name' => 'TUK Demo Nusantara (DEV)',
                    'type' => 'mandiri',
                    'city' => 'Jakarta',
                    'province' => 'DKI Jakarta',
                    'capacity' => 30,
                    'status' => TukStatus::Active,
                    'valid_from' => $date(-180),
                    'is_active' => true,
                ]);

            $adminTuk = $this->ensureUser('admin.tuk@simserti.test', 'Admin TUK Demo', UserRole::AdminTuk, ['tuk_id' => $tuk->id]);
            $adminMitra = $this->ensureUser('admin.mitra@simserti.test', 'Admin Mitra Demo', UserRole::AdminMitra, ['mitra_id' => $mitra->id]);

            $scheme = Scheme::query()->where('code', 'SKM-DEV-001')->first()
                ?? Scheme::query()->where('status', 'aktif')->first()
                ?? Scheme::create([
                    'code' => 'SKM-DEV-001',
                    'name' => 'Skema Demo Administrator Jaringan (DEV)',
                    'type' => 'okupasi',
                    'version' => '1.0',
                    'status' => \App\Enums\SchemeStatus::Active,
                    'effective_from' => $date(-180),
                    'is_active' => true,
                    'notes' => 'DATA PENGEMBANGAN - bukan data resmi LSP.',
                ]);

            $schemeVersion = SchemeVersion::query()
                ->where('scheme_id', $scheme->id)
                ->where('is_current', true)
                ->first()
                ?? SchemeVersion::create([
                    'scheme_id' => $scheme->id,
                    'version' => $scheme->version ?: '1.0',
                    'code' => 'SV-'.$scheme->code.'-10',
                    'name' => $scheme->name.' versi '.($scheme->version ?: '1.0'),
                    'effective_from' => $date(-180),
                    'is_current' => true,
                    'created_by' => $adminLsp->id,
                ]);

            // Asesor: pakai asesor aktif yang sudah ada, lalu tautkan pengguna demo.
            $assessor = Assessor::query()->where('registration_number', 'ASR-DEV-001')->first()
                ?? Assessor::query()->where('is_active', true)->first();

            $asesorUser = $this->ensureUser('asesor.demo@simserti.test', 'Asesor Demo (DEV)', UserRole::Asesor);
            if (! $assessor) {
                $assessor = Assessor::create([
                    'user_id' => $asesorUser->id,
                    'mitra_id' => $mitra->id,
                    'tuk_id' => $tuk->id,
                    'registration_number' => 'ASR-DEV-001',
                    'name' => 'Asesor Demo (DEV)',
                    'email' => 'asesor.demo@simserti.test',
                    'phone' => '0210000021',
                    'certificate_number' => 'SERT-ASR-DEV-001',
                    'certified_at' => $date(-365),
                    'certificate_expires_at' => $date(730),
                    'status' => AssessorStatus::Active,
                    'notes' => 'DATA PENGEMBANGAN - bukan data nyata.',
                    'is_active' => true,
                ]);
            } elseif (! $assessor->user_id) {
                $assessor->forceFill(['user_id' => $asesorUser->id])->save();
            }

            AssessorScheme::query()->firstOrCreate(
                ['assessor_id' => $assessor->id, 'scheme_id' => $scheme->id],
                ['assigned_at' => $date(-90), 'expires_at' => $date(730), 'is_active' => true],
            );

            // Asesi + pengguna portal.
            $applicants = [];
            $asesiData = [
                ['APP-DEV-SEED-001', 'Rina Kartika', 'rina.kartika@simserti.test', '3201010101011001', 'asesi.demo1@simserti.test'],
                ['APP-DEV-SEED-002', 'Dimas Prasetyo', 'dimas.prasetyo@simserti.test', '3201010101011002', 'asesi.demo2@simserti.test'],
                ['APP-DEV-SEED-003', 'Siti Nurhaliza', 'siti.nurhaliza@simserti.test', '3201010101011003', 'asesi.demo3@simserti.test'],
            ];

            foreach ($asesiData as [$number, $name, $email, $nik, $loginEmail]) {
                $user = $this->ensureUser($loginEmail, $name, UserRole::Asesi);

                $applicants[] = Applicant::query()->firstOrCreate(
                    ['nik' => $nik],
                    [
                        'applicant_number' => $number,
                        'user_id' => $user->id,
                        'name' => $name,
                        'email' => $email,
                        'phone' => '081200001'.substr($nik, -3),
                        'education_level' => 'S1',
                        'occupation' => 'Teknisi',
                        'status' => EntityStatus::Active,
                        'profile_status' => ApplicantProfileStatus::Verified,
                        'profile_verified_at' => $ts(-30),
                        'profile_verified_by' => $adminLsp->id,
                        'is_active' => true,
                        'notes' => 'DATA PENGEMBANGAN - bukan data nyata.',
                    ],
                );
            }

            // Registrasi + APL untuk jadwal selesai.
            $registrations = [];
            foreach ($applicants as $index => $applicant) {
                $reg = Registration::query()->firstOrCreate(
                    ['registration_number' => 'REG-DEV-SEED-00'.($index + 1)],
                    [
                        'applicant_id' => $applicant->id,
                        'mitra_id' => $mitra->id,
                        'scheme_id' => $scheme->id,
                        'scheme_version_id' => $schemeVersion->id,
                        'tuk_id' => $tuk->id,
                        'status' => RegistrationStatus::Verified,
                        'source' => 'admin',
                        'created_by' => $adminLsp->id,
                        'updated_by' => $adminLsp->id,
                        'registered_at' => $ts(-25, 9),
                        'submitted_at' => $ts(-24, 9),
                        'verified_at' => $ts(-23, 9),
                        'verified_by' => $adminLsp->id,
                        'notes' => 'DATA PENGEMBANGAN - bukan data nyata.',
                    ],
                );

                $apl01 = Apl01Form::query()->firstOrCreate(
                    ['registration_id' => $reg->id],
                    [
                        'applicant_id' => $applicant->id,
                        'form_number' => 'APL01-DEV-SEED-00'.($index + 1),
                        'purpose' => 'initial',
                        'status' => FormStatus::Verified,
                        'submitted_at' => $ts(-24, 10),
                        'reviewed_at' => $ts(-23, 10),
                        'reviewed_by' => $adminLsp->id,
                    ],
                );

                Apl02Form::query()->firstOrCreate(
                    ['registration_id' => $reg->id],
                    [
                        'applicant_id' => $applicant->id,
                        'apl01_form_id' => $apl01->id,
                        'form_number' => 'APL02-DEV-SEED-00'.($index + 1),
                        'scheme_id' => $scheme->id,
                        'scheme_version_id' => $schemeVersion->id,
                        'status' => Apl02Status::Accepted,
                        'submitted_at' => $ts(-23, 11),
                        'reviewed_at' => $ts(-22, 11),
                        'reviewed_by' => $adminLsp->id,
                    ],
                );

                $registrations[] = $reg;
            }

            // Jadwal 1: selesai lengkap dengan hasil, keputusan, dan sertifikat.
            $completed = AssessmentSchedule::create([
                'schedule_number' => self::MAIN_SCHEDULE_NUMBER,
                'scheme_id' => $scheme->id,
                'scheme_version_id' => $schemeVersion->id,
                'mitra_id' => $mitra->id,
                'tuk_id' => $tuk->id,
                'title' => 'Kegiatan Sertifikasi Demo Lengkap (DEV)',
                'assessment_date' => $date(-10),
                'start_time' => '08:00:00',
                'end_time' => '16:00:00',
                'registration_deadline' => $date(-18),
                'location_name' => $tuk->name,
                'room_name' => 'Ruang Asesmen 1',
                'address_snapshot' => $tuk->address ?: 'Jl. Contoh Pengembangan No. 1',
                'participant_capacity' => 20,
                'participant_count' => count($registrations),
                'scheme_name_snapshot' => $scheme->name,
                'scheme_version_snapshot' => $schemeVersion->version,
                'tuk_name_snapshot' => $tuk->name,
                'tuk_address_snapshot' => $tuk->address ?: 'Jl. Contoh Pengembangan No. 1',
                'status' => ScheduleStatus::Completed,
                'mode' => 'offline',
                'location' => $tuk->name,
                'notes' => 'DATA PENGEMBANGAN - bukan data nyata.',
                'created_by' => $adminLsp->id,
                'updated_by' => $adminLsp->id,
                'published_at' => $ts(-20),
                'confirmed_at' => $ts(-19),
            ]);

            ScheduleAssessor::create([
                'assignment_number' => 'SASG-DEV-SEED-001',
                'assessment_schedule_id' => $completed->id,
                'assessor_id' => $assessor->id,
                'role' => AssessorAssignmentRole::LeadAssessor,
                'status' => AssessorAssignmentStatus::Completed,
                'assigned_at' => $ts(-18, 9),
                'assigned_by' => $adminLsp->id,
                'responded_at' => $ts(-17, 9),
                'accepted_at' => $ts(-17, 9),
                'confirmed_at' => $ts(-16, 9),
            ]);

            $outcomes = [
                ['competent', 'Kompeten', 'Memenuhi seluruh kriteria kompetensi.'],
                ['competent', 'Kompeten', 'Memenuhi seluruh kriteria kompetensi.'],
                ['not_yet_competent', 'Belum Kompeten', 'Perlu perbaikan pada unit tertentu dan asesmen ulang.'],
            ];

            foreach ($registrations as $index => $registration) {
                $applicant = $applicants[$index];
                $isPresent = $index !== 2;
                $attendanceStatus = $isPresent ? AttendanceStatus::Present : AttendanceStatus::Absent;

                ScheduleApplicant::create([
                    'assessment_schedule_id' => $completed->id,
                    'registration_id' => $registration->id,
                    'applicant_id' => $applicant->id,
                    'status' => ScheduleApplicantStatus::Completed,
                    'registered_at' => $ts(-22, 9),
                    'confirmed_at' => $ts(-21, 9),
                ]);

                AttendanceRecord::create([
                    'assessment_schedule_id' => $completed->id,
                    'registration_id' => $registration->id,
                    'status' => $attendanceStatus,
                    'check_in_at' => $isPresent ? $ts(-10, 7, 45) : null,
                    'check_out_at' => $isPresent ? $ts(-10, 16, 5) : null,
                    'notes' => $isPresent ? 'Hadir tepat waktu.' : 'Tidak hadir tanpa keterangan.',
                    'recorded_by' => $adminTuk->id,
                ]);

                $assessment = Assessment::create([
                    'execution_number' => 'ASE-DEV-SEED-00'.($index + 1),
                    'registration_id' => $registration->id,
                    'assessment_schedule_id' => $completed->id,
                    'applicant_id' => $applicant->id,
                    'scheme_id' => $scheme->id,
                    'scheme_version_id' => $schemeVersion->id,
                    'assessor_id' => $assessor->id,
                    'lead_assessor_id' => $assessor->id,
                    'status' => AssessmentStatus::Completed,
                    'documentation_status' => AssessmentDocumentationStatus::Accepted,
                    'started_at' => $ts(-10, 8),
                    'submitted_at' => $ts(-9, 10),
                    'reviewed_at' => $ts(-9, 13),
                    'closed_at' => $ts(-9, 15),
                    'notes' => 'DATA PENGEMBANGAN - bukan data nyata.',
                    'created_by' => $asesorUser->id,
                ]);

                $recommendation = $outcomes[$index][0] === 'competent'
                    ? AssessorRecommendationStatus::Competent
                    : AssessorRecommendationStatus::NotYetCompetent;
                $resultValue = $outcomes[$index][0] === 'competent'
                    ? CompetencyResult::Competent
                    : CompetencyResult::NotYetCompetent;

                $result = AssessmentResult::create([
                    'assessment_id' => $assessment->id,
                    'assessment_execution_id' => $assessment->id,
                    'result_number' => 'RES-DEV-SEED-00'.($index + 1),
                    'registration_id' => $registration->id,
                    'scheme_id' => $scheme->id,
                    'scheme_version_id' => $schemeVersion->id,
                    'lead_assessor_id' => $assessor->id,
                    'result_status' => AssessmentResultStatus::Reviewed,
                    'assessor_recommendation' => $recommendation,
                    'recommendation_notes' => $outcomes[$index][2],
                    'summary' => 'Hasil asesmen demo: '.$outcomes[$index][1].'.',
                    'result' => $resultValue,
                    'submitted_at' => $ts(-9, 10),
                    'reviewed_at' => $ts(-9, 13),
                    'version_number' => 1,
                    'created_by' => $asesorUser->id,
                    'updated_by' => $adminLsp->id,
                ]);

                $decisionStatus = $outcomes[$index][0] === 'competent'
                    ? CertificationDecisionStatus::Competent
                    : CertificationDecisionStatus::NotYetCompetent;

                $decision = CertificationDecision::create([
                    'registration_id' => $registration->id,
                    'assessment_id' => $assessment->id,
                    'assessment_result_id' => $result->id,
                    'assessment_execution_id' => $assessment->id,
                    'applicant_id' => $applicant->id,
                    'scheme_id' => $scheme->id,
                    'scheme_version_id' => $schemeVersion->id,
                    'mitra_id' => $mitra->id,
                    'tuk_id' => $tuk->id,
                    'assessor_recommendation' => $recommendation,
                    'decision_number' => 'KEP-DEV-SEED-00'.($index + 1),
                    'decision_status' => $decisionStatus,
                    'decision_reason' => $outcomes[$index][2],
                    'decided_by' => $adminLsp->id,
                    'decided_by_name' => $adminLsp->name,
                    'decided_at' => $ts(-8, 11),
                    'effective_date' => $date(-8),
                    'expiry_date' => $decisionStatus === CertificationDecisionStatus::Competent ? $date(1087) : null,
                    'version_number' => 1,
                    'is_current' => true,
                    'created_by' => $adminLsp->id,
                    'updated_by' => $adminLsp->id,
                ]);

                if ($decisionStatus === CertificationDecisionStatus::Competent) {
                    Certificate::create([
                        'certificate_number' => 'CERT-DEV-SEED-00'.($index + 1),
                        'certification_decision_id' => $decision->id,
                        'registration_id' => $registration->id,
                        'applicant_id' => $applicant->id,
                        'scheme_id' => $scheme->id,
                        'status' => CertificateStatus::Active,
                        'issued_at' => $ts(-7, 13),
                        'valid_from' => $date(-7),
                        'valid_until' => $date(1087),
                        'verification_code' => 'VER-DEV-SEED-00'.($index + 1),
                        'verification_token' => 'token-dev-seed-00'.($index + 1),
                        'verification_url' => url('/verifikasi-sertifikat/token-dev-seed-00'.($index + 1)),
                        'issued_by' => $adminLsp->id,
                    ]);
                }
            }

            // Jadwal 2: mendatang (confirmed) untuk variasi status dan draft.
            $upcoming = AssessmentSchedule::create([
                'schedule_number' => 'JAD-DEV-SEED-002',
                'scheme_id' => $scheme->id,
                'scheme_version_id' => $schemeVersion->id,
                'mitra_id' => $mitra->id,
                'tuk_id' => $tuk->id,
                'title' => 'Kegiatan Sertifikasi Demo Mendatang (DEV)',
                'assessment_date' => $date(7),
                'start_time' => '09:00:00',
                'end_time' => '15:00:00',
                'registration_deadline' => $date(-1),
                'location_name' => $tuk->name,
                'room_name' => 'Ruang Asesmen 2',
                'address_snapshot' => $tuk->address ?: 'Jl. Contoh Pengembangan No. 1',
                'participant_capacity' => 15,
                'participant_count' => 2,
                'scheme_name_snapshot' => $scheme->name,
                'scheme_version_snapshot' => $schemeVersion->version,
                'tuk_name_snapshot' => $tuk->name,
                'tuk_address_snapshot' => $tuk->address ?: 'Jl. Contoh Pengembangan No. 1',
                'status' => ScheduleStatus::Confirmed,
                'mode' => 'offline',
                'location' => $tuk->name,
                'notes' => 'DATA PENGEMBANGAN - bukan data nyata.',
                'created_by' => $adminLsp->id,
                'updated_by' => $adminLsp->id,
                'published_at' => $ts(-5),
                'confirmed_at' => $ts(-4),
            ]);

            ScheduleAssessor::create([
                'assignment_number' => 'SASG-DEV-SEED-002',
                'assessment_schedule_id' => $upcoming->id,
                'assessor_id' => $assessor->id,
                'role' => AssessorAssignmentRole::LeadAssessor,
                'status' => AssessorAssignmentStatus::Confirmed,
                'assigned_at' => $ts(-4, 9),
                'assigned_by' => $adminLsp->id,
                'responded_at' => $ts(-3, 9),
                'accepted_at' => $ts(-3, 9),
                'confirmed_at' => $ts(-2, 9),
            ]);

            foreach ([0, 1] as $index) {
                $registration = $registrations[$index];

                ScheduleApplicant::create([
                    'assessment_schedule_id' => $upcoming->id,
                    'registration_id' => $registration->id,
                    'applicant_id' => $registration->applicant_id,
                    'status' => ScheduleApplicantStatus::Confirmed,
                    'registered_at' => $ts(-4, 9),
                    'confirmed_at' => $ts(-3, 9),
                ]);
            }

            // Dokumentasi kegiatan privat (contoh berkas PDF sederhana).
            $docPath = 'physical-documents/documentation/'.$completed->id.'/dokumentasi-kegiatan-demo.pdf';
            $docContent = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [] /Count 0 >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";
            Storage::disk('local')->put($docPath, $docContent);

            FileAttachment::query()->firstOrCreate(
                [
                    'attachable_type' => $completed->getMorphClass(),
                    'attachable_id' => $completed->id,
                    'path' => $docPath,
                ],
                [
                    'category' => 'dokumentasi_kegiatan',
                    'disk' => 'local',
                    'original_name' => 'dokumentasi-kegiatan-demo.pdf',
                    'mime_type' => 'application/pdf',
                    'size' => strlen($docContent),
                    'checksum' => hash('sha256', $docContent),
                    'is_private' => true,
                    'uploaded_by' => $adminTuk->id,
                    'metadata' => ['title' => 'Dokumentasi Kegiatan Demo (DEV)'],
                ],
            );

            // Dokumen administrasi & pelaporan fisik untuk jadwal selesai.
            $workflow = app(PhysicalDocumentWorkflowService::class);
            $checklists = app(PhysicalChecklistService::class);
            $packages = app(PhysicalReportPackageService::class);

            $printedTypes = [
                DocumentType::DaftarHadirAsesi->value,
                DocumentType::BeritaAcaraPelaksanaan->value,
            ];

            foreach (DocumentType::cases() as $type) {
                $record = $workflow->ensureDraft($adminTuk, $completed, $type);
                if ($record->status === 'draft') {
                    $workflow->submitForReview($record, $adminTuk);
                    $record->refresh();
                }
                if ($record->status === 'under_review') {
                    $workflow->approve($record, $adminLsp, 'Data sesuai hasil kegiatan (DEV).');
                    $record->refresh();
                }
                if ($record->status === 'approved') {
                    $record = $workflow->finalize($record, $adminLsp);
                }
                if (in_array($type->value, $printedTypes, true)) {
                    $workflow->logPrint($record, $adminLsp, 'pdf', 'print');
                }
            }

            $checklist = $checklists->ensureChecklist($adminTuk, $completed);
            if ($checklist->status !== 'final') {
                $items = [];
                foreach ($checklist->items as $item) {
                    $items[$item->id] = [
                        'is_completed' => 1,
                        'is_required' => $item->is_required ? 1 : 0,
                        'notes' => $item->is_required ? 'Diperiksa saat verifikasi berkas (DEV).' : null,
                    ];
                }
                $checklists->updateItems($checklist, $items, $adminTuk);
                $checklist->refresh()->load('items');
                $checklists->finalize($checklist, $adminTuk);
            }

            foreach ([PackageType::AdministrasiKegiatan, PackageType::LaporanHasilPelaksanaan] as $packageType) {
                $package = $packages->createDraft($adminLsp, $completed, $packageType);
                if ($package->status === 'draft') {
                    $packages->finalize($package, $adminLsp);
                }
            }

            // Draf untuk jadwal mendatang (contoh pekerjaan Admin TUK).
            $draft = $workflow->ensureDraft($adminTuk, $upcoming, DocumentType::KeputusanPelaksanaan);
            $upcomingChecklist = $checklists->ensureChecklist($adminTuk, $upcoming);
            if ($upcomingChecklist->items->isNotEmpty()) {
                $firstItem = $upcomingChecklist->items->first();
                $checklists->updateItems($upcomingChecklist, [
                    $firstItem->id => ['is_completed' => 1, 'is_required' => $firstItem->is_required ? 1 : 0, 'notes' => 'Persiapan awal (DEV).'],
                ], $adminTuk);
            }
            unset($draft);
        });

        $this->command?->info('Seeder kegiatan sertifikasi demo selesai.');
        $this->command?->line('Akun demo (password: password): admin.lsp@simserti.test, admin.tuk@simserti.test, direktur@simserti.test, asesor.demo@simserti.test, asesi.demo1@simserti.test s.d. asesi.demo3@simserti.test');
        $this->command?->line('Jadwal selesai: '.self::MAIN_SCHEDULE_NUMBER.' — 11 dokumen final, checklist final, 2 paket laporan final, sertifikat, dokumentasi.');
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function ensureUser(string $email, string $name, UserRole $role, array $extra = []): User
    {
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'is_active' => true,
                ...$extra,
            ]);
        }

        if (! $user->hasRole($role->value)) {
            $user->assignRole($role->value);
        }

        return $user;
    }
}
