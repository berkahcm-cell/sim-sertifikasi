<?php

namespace App\Services\Dashboard;

use App\Enums\CompetencyResult;
use App\Enums\DecisionStatus;
use App\Enums\RegistrationStatus;
use App\Models\User;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use Illuminate\Support\Facades\DB;

class AdminMitraDashboardService extends DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function data(User $user, DateRange $range): array
    {
        return $this->remember($user, 'admin_mitra', $range, function () use ($user, $range): array {
            $mitraId = $user->mitra_id;
            $registrations = $this->dataScope->registrations($user);
            $registrationsInRange = (clone $registrations)->whereBetween('registered_at', [$range->from, $range->to]);

            $totalParticipants = (clone $registrations)->distinct()->count('applicant_id');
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

            $scheduledParticipants = $mitraId
                ? ScheduleApplicant::query()
                    ->whereHas('registration', fn ($query) => $query->where('mitra_id', $mitraId))
                    ->whereHas('schedule', fn ($query) => $query->whereBetween('assessment_date', [$range->fromDate(), $range->toDate()]))
                    ->distinct()
                    ->count('applicant_id')
                : 0;

            $competent = $mitraId
                ? CertificationDecision::query()
                    ->whereHas('registration', fn ($query) => $query->where('mitra_id', $mitraId))
                    ->where('status', DecisionStatus::Competent->value)
                    ->whereBetween('decided_at', [$range->from, $range->to])
                    ->count()
                : 0;
            $notYetCompetent = $mitraId
                ? CertificationDecision::query()
                    ->whereHas('registration', fn ($query) => $query->where('mitra_id', $mitraId))
                    ->where('status', DecisionStatus::NotYetCompetent->value)
                    ->whereBetween('decided_at', [$range->from, $range->to])
                    ->count()
                : 0;
            $issuedCertificates = $mitraId
                ? Certificate::query()
                    ->whereHas('registration', fn ($query) => $query->where('mitra_id', $mitraId))
                    ->whereBetween('issued_at', [$range->from, $range->to])
                    ->whereNotNull('issued_at')
                    ->count()
                : 0;

            $trend = $this->monthlySeries(clone $registrations, 'registered_at', $range);
            $status = $this->enumDistribution(clone $registrations, 'status', RegistrationStatus::cases());
            $results = $this->enumDistribution(
                AssessmentResult::query()
                    ->whereHas('assessment.registration', fn ($query) => $query->where('mitra_id', $mitraId))
                    ->whereBetween('assessed_at', [$range->from, $range->to]),
                'result',
                CompetencyResult::cases(),
            );

            $schemeDistribution = $mitraId
                ? Registration::query()
                    ->join('schemes', 'schemes.id', '=', 'registrations.scheme_id')
                    ->where('registrations.mitra_id', $mitraId)
                    ->whereBetween('registrations.registered_at', [$range->from, $range->to])
                    ->selectRaw('schemes.name AS label, COUNT(*) AS aggregate')
                    ->groupBy('schemes.name')
                    ->orderByDesc('aggregate')
                    ->limit(8)
                    ->get()
                : collect();

            $latestParticipants = (clone $registrationsInRange)
                ->with(['applicant:id,name', 'scheme:id,name'])
                ->latest('registered_at')
                ->limit(8)
                ->get()
                ->map(fn (Registration $registration): array => [
                    'peserta' => $registration->applicant?->name ?? '-',
                    'nomor' => $registration->registration_number,
                    'skema' => $registration->scheme?->name ?? '-',
                    'status' => $this->badge($registration->status),
                    'tanggal' => $this->date($registration->registered_at),
                ])
                ->all();

            $statusCounts = (clone $registrationsInRange)
                ->select('status', DB::raw('COUNT(*) AS aggregate'))
                ->groupBy('status')
                ->pluck('aggregate', 'status');
            $statusRows = collect(RegistrationStatus::cases())
                ->map(fn (RegistrationStatus $statusCase): array => [
                    'status' => $this->badge($statusCase),
                    'jumlah' => (string) (int) ($statusCounts[$statusCase->value] ?? 0),
                ])
                ->all();

            $schedules = $mitraId
                ? ScheduleApplicant::query()
                    ->with(['applicant:id,name', 'schedule.scheme:id,name'])
                    ->whereHas('registration', fn ($query) => $query->where('mitra_id', $mitraId))
                    ->whereHas('schedule', fn ($query) => $query->whereBetween('assessment_date', [$range->fromDate(), $range->toDate()]))
                    ->latest('created_at')
                    ->limit(8)
                    ->get()
                    ->map(fn (ScheduleApplicant $row): array => [
                        'tanggal' => $this->date($row->schedule?->assessment_date),
                        'waktu' => $row->schedule ? substr((string) $row->schedule->start_time, 0, 5).' - '.substr((string) $row->schedule->end_time, 0, 5) : '-',
                        'peserta' => $row->applicant?->name ?? '-',
                        'skema' => $row->schedule?->scheme?->name ?? '-',
                        'status' => $this->badge($row->status),
                    ])
                    ->all()
                : [];

            $certificates = $mitraId
                ? Certificate::query()
                    ->with(['applicant:id,name', 'scheme:id,name'])
                    ->whereHas('registration', fn ($query) => $query->where('mitra_id', $mitraId))
                    ->whereBetween('issued_at', [$range->from, $range->to])
                    ->latest('issued_at')
                    ->limit(8)
                    ->get()
                    ->map(fn (Certificate $certificate): array => [
                        'nomor' => $certificate->certificate_number,
                        'peserta' => $certificate->applicant?->name ?? '-',
                        'skema' => $certificate->scheme?->name ?? '-',
                        'status' => $this->badge($certificate->status),
                        'terbit' => $this->date($certificate->issued_at),
                    ])
                    ->all()
                : [];

            $activities = (clone $registrationsInRange)
                ->with('applicant:id,name')
                ->latest('registered_at')
                ->limit(6)
                ->get()
                ->map(fn (Registration $registration): array => [
                    'title' => 'Pendaftaran '.$registration->registration_number,
                    'description' => ($registration->applicant?->name ?? 'Peserta').' — '.$registration->status->label(),
                    'time' => $this->dateTime($registration->registered_at),
                    'icon' => 'bi-clipboard-plus',
                    'variant' => 'info',
                ])
                ->all();

            return [
                'role' => 'admin_mitra',
                'title' => 'Dashboard Admin Mitra',
                'subtitle' => $mitraId
                    ? 'Data peserta dan sertifikasi untuk mitra '.$user->mitra?->name.'.'
                    : 'Akun belum terhubung ke mitra. Data operasional tidak tersedia.',
                'range' => $range,
                'kpis' => [
                    $this->kpi('Total Peserta', $totalParticipants, 'bi-people-fill', 'primary'),
                    $this->kpi('Pendaftaran Baru', $newRegistrations, 'bi-clipboard-plus', 'primary', $range->label),
                    $this->kpi('Menunggu Verifikasi', $waitingVerification, 'bi-hourglass-split', 'warning'),
                    $this->kpi('Perlu Revisi', $revision, 'bi-arrow-counterclockwise', 'danger'),
                    $this->kpi('Terverifikasi', $verified, 'bi-patch-check', 'success'),
                    $this->kpi('Peserta Terjadwal', $scheduledParticipants, 'bi-calendar-event', 'info'),
                    $this->kpi('Kompeten', $competent, 'bi-check2-circle', 'success'),
                    $this->kpi('Belum Kompeten', $notYetCompetent, 'bi-x-circle', 'warning'),
                    $this->kpi('Sertifikat Diterbitkan', $issuedCertificates, 'bi-award-fill', 'success'),
                ],
                'charts' => [
                    $this->chart('Pendaftaran Peserta per Bulan', 'line', $trend['labels'], [[
                        'label' => 'Pendaftaran',
                        'data' => $trend['data'],
                        'fill' => true,
                    ]]),
                    $this->chart('Status Pendaftaran', 'doughnut', $status['labels'], [[
                        'label' => 'Pendaftaran',
                        'data' => $status['data'],
                    ]]),
                    $this->chart('Hasil Asesmen', 'doughnut', $results['labels'], [[
                        'label' => 'Hasil',
                        'data' => $results['data'],
                    ]], null, 'Belum ada hasil asesmen pada periode ini.'),
                    $this->groupedChart('Distribusi Skema Sertifikasi', 'bar', $schemeDistribution, 'Pendaftaran'),
                ],
                'tables' => [
                    $this->table('Peserta Terbaru', [
                        'peserta' => 'Peserta',
                        'nomor' => 'Nomor',
                        'skema' => 'Skema',
                        'status' => 'Status',
                        'tanggal' => 'Tanggal',
                    ], $latestParticipants),
                    $this->table('Rekap Status Pendaftaran', [
                        'status' => 'Status',
                        'jumlah' => 'Jumlah',
                    ], $statusRows),
                    $this->table('Jadwal Peserta', [
                        'tanggal' => 'Tanggal',
                        'waktu' => 'Waktu',
                        'peserta' => 'Peserta',
                        'skema' => 'Skema',
                        'status' => 'Status',
                    ], $schedules),
                    $this->table('Sertifikat Terbaru', [
                        'nomor' => 'Nomor',
                        'peserta' => 'Peserta',
                        'skema' => 'Skema',
                        'status' => 'Status',
                        'terbit' => 'Terbit',
                    ], $certificates),
                ],
                'activities' => $this->activities($activities),
                'quick_actions' => [
                    $this->shortcut('Data Peserta', 'bi-people', 'applicants.index', 'applicants.view'),
                    $this->shortcut('Tambah Peserta', 'bi-person-plus', 'applicants.create', 'applicants.create'),
                    $this->shortcut('Status Pendaftaran', 'bi-list-check', 'registrations.index', 'registrations.view'),
                    $this->shortcut('Lihat Jadwal', 'bi-calendar3', 'assessment-schedules.index', 'assessment-schedule.view'),
                    $this->shortcut('Laporan Mitra', 'bi-bar-chart-line', 'admin.reports.mitras.index', 'reports.mitra.view'),
                ],
            ];
        });
    }
}
