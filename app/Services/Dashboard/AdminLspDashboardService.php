<?php

namespace App\Services\Dashboard;

use App\Enums\Apl02Status;
use App\Enums\ApplicantProfileStatus;
use App\Enums\AssessmentStatus;
use App\Enums\CompetencyResult;
use App\Enums\DecisionStatus;
use App\Enums\FormStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ScheduleStatus;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;

class AdminLspDashboardService extends DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function data(User $user, DateRange $range): array
    {
        return $this->remember($user, 'admin_lsp', $range, function () use ($range): array {
            $registrations = Registration::query();
            $registrationsInRange = (clone $registrations)->whereBetween('registered_at', [$range->from, $range->to]);

            $newRegistrations = (clone $registrationsInRange)->count();
            $waitingVerification = (clone $registrationsInRange)
                ->where('status', RegistrationStatus::Submitted->value)
                ->count();
            $revision = (clone $registrationsInRange)
                ->where('status', RegistrationStatus::Revision->value)
                ->count();
            $verified = (clone $registrationsInRange)
                ->where('status', RegistrationStatus::Verified->value)
                ->count();

            $apl01Incomplete = (clone $registrationsInRange)
                ->where(function ($query): void {
                    $query->whereDoesntHave('apl01Form')
                        ->orWhereHas('apl01Form', fn ($form) => $form->whereNotIn('status', [FormStatus::Approved->value, FormStatus::Verified->value]));
                })
                ->count();
            $apl02Incomplete = (clone $registrationsInRange)
                ->where(function ($query): void {
                    $query->whereDoesntHave('apl02Form')
                        ->orWhereHas('apl02Form', fn ($form) => $form->whereNotIn('status', [Apl02Status::Accepted->value]));
                })
                ->count();

            $today = now((string) config('app.timezone', 'Asia/Jakarta'))->startOfDay();
            $upcomingStart = $range->from->greaterThan($today) ? $range->from->toDateString() : $today->toDateString();
            $upcomingSchedules = $range->to->greaterThanOrEqualTo($today)
                ? AssessmentSchedule::query()
                    ->whereBetween('assessment_date', [$upcomingStart, $range->toDate()])
                    ->whereIn('status', [ScheduleStatus::Scheduled->value, ScheduleStatus::Rescheduled->value])
                    ->count()
                : 0;

            $assessmentsInProgress = Assessment::query()
                ->where('status', AssessmentStatus::InProgress->value)
                ->whereBetween('created_at', [$range->from, $range->to])
                ->count();
            $assessmentsCompleted = Assessment::query()
                ->where('status', AssessmentStatus::Closed->value)
                ->whereBetween('created_at', [$range->from, $range->to])
                ->count();
            $pendingDecisions = CertificationDecision::query()
                ->where('status', DecisionStatus::Pending->value)
                ->whereBetween('created_at', [$range->from, $range->to])
                ->count();
            $issuedCertificates = $this->countBetween(
                Certificate::query()->whereNotNull('issued_at'),
                'issued_at',
                $range,
            );

            // Master data asesi (Sprint 11A) dihitung langsung dari PostgreSQL.
            $applicants = Applicant::query();
            $applicantsInRange = (clone $applicants)->whereBetween('created_at', [$range->from, $range->to]);
            $totalApplicants = (clone $applicants)->count();
            $newApplicants = (clone $applicantsInRange)->count();
            $completeProfiles = (clone $applicants)
                ->whereIn('profile_status', [
                    ApplicantProfileStatus::Complete->value,
                    ApplicantProfileStatus::Verified->value,
                ])
                ->count();
            $incompleteProfiles = (clone $applicants)
                ->where('profile_status', ApplicantProfileStatus::Incomplete->value)
                ->count();
            $awaitingVerification = (clone $applicants)
                ->where('profile_status', ApplicantProfileStatus::Complete->value)
                ->count();
            $profilesNeedingRevision = (clone $applicants)
                ->where('profile_status', ApplicantProfileStatus::NeedsRevision->value)
                ->count();
            $activeApplicants = (clone $applicants)->where('is_active', true)->count();

            $applicantsByScheme = Applicant::query()
                ->join('registrations', 'registrations.applicant_id', '=', 'applicants.id')
                ->join('schemes', 'schemes.id', '=', 'registrations.scheme_id')
                ->selectRaw('schemes.name AS label, COUNT(DISTINCT applicants.id) AS aggregate')
                ->groupBy('schemes.name')
                ->orderByDesc('aggregate')
                ->limit(8)
                ->get();

            $applicantsByMitra = Applicant::query()
                ->join('registrations', 'registrations.applicant_id', '=', 'applicants.id')
                ->join('mitras', 'mitras.id', '=', 'registrations.mitra_id')
                ->selectRaw('mitras.name AS label, COUNT(DISTINCT applicants.id) AS aggregate')
                ->groupBy('mitras.name')
                ->orderByDesc('aggregate')
                ->limit(8)
                ->get();

            $applicantTrend = $this->monthlySeries(Applicant::query(), 'created_at', $range);

            $latestApplicants = (clone $applicantsInRange)
                ->latest('created_at')
                ->limit(8)
                ->get()
                ->map(fn (Applicant $applicant): array => [
                    'nomor' => $applicant->applicant_number ?? '-',
                    'nama' => $applicant->name,
                    'nik' => $applicant->maskedNik() ?? '-',
                    'status_profil' => $this->badge($applicant->profile_status),
                    'aktif' => $this->badge($applicant->is_active ? 'active' : 'inactive'),
                ])
                ->all();

            $trend = $this->monthlySeries(Registration::query(), 'registered_at', $range);
            $status = $this->enumDistribution(Registration::query(), 'status', RegistrationStatus::cases());
            $results = $this->enumDistribution(
                AssessmentResult::query()->whereBetween('assessed_at', [$range->from, $range->to]),
                'result',
                CompetencyResult::cases(),
            );

            $certificatesByScheme = Certificate::query()
                ->join('schemes', 'schemes.id', '=', 'certificates.scheme_id')
                ->whereBetween('certificates.issued_at', [$range->from, $range->to])
                ->selectRaw('schemes.name AS label, COUNT(*) AS aggregate')
                ->groupBy('schemes.name')
                ->orderByDesc('aggregate')
                ->limit(8)
                ->get();

            $assessmentsByTuk = Assessment::query()
                ->leftJoin('registrations', 'registrations.id', '=', 'assessments.registration_id')
                ->leftJoin('tuks', 'tuks.id', '=', 'registrations.tuk_id')
                ->whereBetween('assessments.created_at', [$range->from, $range->to])
                ->selectRaw("COALESCE(tuks.name, 'Belum ditentukan') AS label, COUNT(*) AS aggregate")
                ->groupBy('label')
                ->orderByDesc('aggregate')
                ->limit(8)
                ->get();

            $latestRegistrations = (clone $registrationsInRange)
                ->with(['applicant:id,name', 'scheme:id,name'])
                ->latest('registered_at')
                ->limit(8)
                ->get()
                ->map(fn (Registration $registration): array => [
                    'nomor' => $registration->registration_number,
                    'peserta' => $registration->applicant?->name ?? '-',
                    'skema' => $registration->scheme?->name ?? '-',
                    'status' => $this->badge($registration->status),
                    'tanggal' => $this->date($registration->registered_at),
                ])
                ->all();

            $upcoming = AssessmentSchedule::query()
                ->with(['tuk:id,name', 'scheme:id,name'])
                ->whereDate('assessment_date', '>=', $today->toDateString())
                ->when($range->to->greaterThanOrEqualTo($today), fn ($query) => $query
                    ->whereDate('assessment_date', '<=', $range->to->toDateString()))
                ->orderBy('assessment_date')
                ->limit(8)
                ->get()
                ->map(fn (AssessmentSchedule $schedule): array => [
                    'tanggal' => $this->date($schedule->assessment_date),
                    'waktu' => substr((string) $schedule->start_time, 0, 5).' - '.substr((string) $schedule->end_time, 0, 5),
                    'tuk' => $schedule->tuk?->name ?? '-',
                    'skema' => $schedule->scheme?->name ?? '-',
                    'status' => $this->badge($schedule->status),
                ])
                ->all();

            $unfinished = Assessment::query()
                ->with(['registration.applicant:id,name', 'registration.scheme:id,name', 'assessor:id,name'])
                ->whereIn('status', [
                    AssessmentStatus::NotStarted->value,
                    AssessmentStatus::InProgress->value,
                    AssessmentStatus::Submitted->value,
                    AssessmentStatus::Reviewed->value,
                ])
                ->whereBetween('created_at', [$range->from, $range->to])
                ->latest('created_at')
                ->limit(8)
                ->get()
                ->map(fn (Assessment $assessment): array => [
                    'peserta' => $assessment->registration?->applicant?->name ?? '-',
                    'skema' => $assessment->registration?->scheme?->name ?? '-',
                    'asesor' => $assessment->assessor?->name ?? '-',
                    'status' => $this->badge($assessment->status),
                ])
                ->all();

            $decisions = CertificationDecision::query()
                ->with(['registration.applicant:id,name'])
                ->where('status', DecisionStatus::Pending->value)
                ->whereBetween('created_at', [$range->from, $range->to])
                ->latest('created_at')
                ->limit(8)
                ->get()
                ->map(fn (CertificationDecision $decision): array => [
                    'nomor' => $decision->decision_number ?? 'Belum bernomor',
                    'peserta' => $decision->registration?->applicant?->name ?? '-',
                    'status' => $this->badge($decision->status),
                    'tanggal' => $this->date($decision->created_at),
                ])
                ->all();

            $activities = AuditLog::query()
                ->latest('created_at')
                ->limit(8)
                ->get()
                ->map(fn (AuditLog $log): array => [
                    'title' => ucfirst(str_replace('_', ' ', $log->action)),
                    'description' => trim(($log->actor_name ? $log->actor_name.' — ' : '').($log->summary ?? '-')),
                    'time' => $this->dateTime($log->created_at),
                    'icon' => 'bi-activity',
                    'variant' => 'info',
                ])
                ->all();

            return [
                'role' => 'admin_lsp',
                'title' => 'Dashboard Admin LSP',
                'subtitle' => 'Pemantauan pendaftaran, kelengkapan formulir, jadwal, asesmen, dan sertifikasi.',
                'range' => $range,
                'kpis' => [
                    $this->kpi('Pendaftaran Baru', $newRegistrations, 'bi-clipboard-plus', 'primary', $range->label),
                    $this->kpi('Menunggu Verifikasi', $waitingVerification, 'bi-hourglass-split', 'warning'),
                    $this->kpi('Perlu Revisi', $revision, 'bi-arrow-counterclockwise', 'danger'),
                    $this->kpi('Terverifikasi', $verified, 'bi-patch-check', 'success'),
                    $this->kpi('APL-01 Belum Lengkap', $apl01Incomplete, 'bi-file-earmark-x', 'warning'),
                    $this->kpi('APL-02 Belum Lengkap', $apl02Incomplete, 'bi-file-earmark-x', 'warning'),
                    $this->kpi('Jadwal Mendatang', $upcomingSchedules, 'bi-calendar-event', 'info'),
                    $this->kpi('Asesmen Berlangsung', $assessmentsInProgress, 'bi-play-circle', 'info'),
                    $this->kpi('Asesmen Selesai', $assessmentsCompleted, 'bi-check2-circle', 'success'),
                    $this->kpi('Keputusan Menunggu', $pendingDecisions, 'bi-hourglass', 'warning'),
                    $this->kpi('Sertifikat Diterbitkan', $issuedCertificates, 'bi-award-fill', 'success'),
                    $this->kpi('Total Asesi', $totalApplicants, 'bi-people-fill', 'primary', $range->label),
                    $this->kpi('Asesi Baru Bulan Ini', $newApplicants, 'bi-person-plus-fill', 'info', $range->label),
                    $this->kpi('Profil Lengkap', $completeProfiles, 'bi-person-check-fill', 'success'),
                    $this->kpi('Profil Belum Lengkap', $incompleteProfiles, 'bi-person-exclamation', 'warning'),
                    $this->kpi('Menunggu Verifikasi Profil', $awaitingVerification, 'bi-shield-check', 'info'),
                    $this->kpi('Profil Perlu Revisi', $profilesNeedingRevision, 'bi-person-dash-fill', 'danger'),
                    $this->kpi('Asesi Aktif', $activeApplicants, 'bi-person-badge-fill', 'success'),
                ],
                'charts' => [
                    $this->chart('Pendaftaran per Bulan', 'line', $trend['labels'], [[
                        'label' => 'Pendaftaran',
                        'data' => $trend['data'],
                        'fill' => true,
                    ]]),
                    $this->chart('Peserta berdasarkan Status', 'doughnut', $status['labels'], [[
                        'label' => 'Pendaftaran',
                        'data' => $status['data'],
                    ]]),
                    $this->chart('Pendaftaran Asesi per Bulan', 'line', $applicantTrend['labels'], [[
                        'label' => 'Asesi Baru',
                        'data' => $applicantTrend['data'],
                        'fill' => true,
                    ]]),
                    $this->groupedChart('Asesi per Skema', 'bar', $applicantsByScheme, 'Asesi'),
                    $this->groupedChart('Asesi per Mitra', 'bar', $applicantsByMitra, 'Asesi'),
                    $this->chart('Hasil Asesmen K/BK', 'doughnut', $results['labels'], [[
                        'label' => 'Hasil',
                        'data' => $results['data'],
                    ]], null, 'Belum ada hasil asesmen pada periode ini.'),
                    $this->groupedChart('Sertifikasi berdasarkan Skema', 'bar', $certificatesByScheme, 'Sertifikat'),
                    $this->groupedChart('Jumlah Asesmen berdasarkan TUK', 'bar', $assessmentsByTuk, 'Asesmen'),
                ],
                'applicants' => [
                    'total' => $totalApplicants,
                    'new_in_range' => $newApplicants,
                    'complete_profiles' => $completeProfiles,
                    'incomplete_profiles' => $incompleteProfiles,
                    'awaiting_verification' => $awaitingVerification,
                    'needs_revision' => $profilesNeedingRevision,
                    'active' => $activeApplicants,
                    'by_scheme' => $applicantsByScheme->map(static fn ($row): array => [
                        'label' => (string) $row->label,
                        'count' => (int) $row->aggregate,
                    ])->all(),
                    'by_mitra' => $applicantsByMitra->map(static fn ($row): array => [
                        'label' => (string) $row->label,
                        'count' => (int) $row->aggregate,
                    ])->all(),
                    'monthly' => $applicantTrend,
                ],
                'tables' => [
                    $this->table('Pendaftaran Terbaru', [
                        'nomor' => 'Nomor',
                        'peserta' => 'Peserta',
                        'skema' => 'Skema',
                        'status' => 'Status',
                        'tanggal' => 'Tanggal',
                    ], $latestRegistrations),
                    $this->table('Jadwal Terdekat', [
                        'tanggal' => 'Tanggal',
                        'waktu' => 'Waktu',
                        'tuk' => 'TUK',
                        'skema' => 'Skema',
                        'status' => 'Status',
                    ], $upcoming),
                    $this->table('Asesmen Belum Selesai', [
                        'peserta' => 'Peserta',
                        'skema' => 'Skema',
                        'asesor' => 'Asesor',
                        'status' => 'Status',
                    ], $unfinished),
                    $this->table('Asesi Terbaru', [
                        'nomor' => 'Nomor Asesi',
                        'nama' => 'Nama',
                        'nik' => 'NIK (Disamarkan)',
                        'status_profil' => 'Status Profil',
                        'aktif' => 'Status Aktif',
                    ], $latestApplicants),
                    $this->table('Proses Keputusan Sertifikasi', [
                        'nomor' => 'Nomor',
                        'peserta' => 'Peserta',
                        'status' => 'Status',
                        'tanggal' => 'Tanggal',
                    ], $decisions),
                ],
                'activities' => $this->activities($activities),
                'quick_actions' => [
                    $this->shortcut('Master Asesi', 'bi-person-vcard', 'applicants.index', 'applicants.view'),
                    $this->shortcut('Verifikasi Pendaftaran', 'bi-patch-check', 'registrations.index', 'registrations.verify'),
                    $this->shortcut('Jadwal Asesmen', 'bi-calendar3', 'assessment-schedules.index', 'assessment-schedule.view'),
                    $this->shortcut('Penugasan Asesor', 'bi-person-badge', 'assessor-assignments.index', 'assessor-assignment.view'),
                    $this->shortcut('Keputusan Sertifikasi', 'bi-check2-square', 'certification-decisions.index', 'certification-decision.view'),
                    $this->shortcut('Sertifikat', 'bi-award', 'certificates.index', 'certificates.view'),
                    $this->shortcut('Laporan', 'bi-bar-chart-line', 'admin.reports.dashboard', 'reports.dashboard.view'),
                ],
            ];
        });
    }
}
