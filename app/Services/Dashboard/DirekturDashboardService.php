<?php

namespace App\Services\Dashboard;

use App\Enums\AssessmentStatus;
use App\Enums\DecisionStatus;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;

class DirekturDashboardService extends DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function data(User $user, DateRange $range): array
    {
        return $this->remember($user, 'direktur', $range, function () use ($range): array {
            $completedAssessments = Assessment::query()
                ->where('status', AssessmentStatus::Closed->value)
                ->whereBetween('created_at', [$range->from, $range->to])
                ->count();
            $issuedCertificates = $this->countBetween(
                Certificate::query()->whereNotNull('issued_at'),
                'issued_at',
                $range,
            );

            $decisionsBase = CertificationDecision::query()
                ->whereBetween('decided_at', [$range->from, $range->to])
                ->whereIn('status', [
                    DecisionStatus::Competent->value,
                    DecisionStatus::NotYetCompetent->value,
                ]);
            $competent = (clone $decisionsBase)->where('status', DecisionStatus::Competent->value)->count();
            $notYetCompetent = (clone $decisionsBase)->where('status', DecisionStatus::NotYetCompetent->value)->count();
            $totalDecided = $competent + $notYetCompetent;
            $competentPercentage = $totalDecided > 0 ? round(($competent / $totalDecided) * 100, 1) : 0;
            $notCompetentPercentage = $totalDecided > 0 ? round(($notYetCompetent / $totalDecided) * 100, 1) : 0;

            $certificateTrend = $this->monthlySeries(
                Certificate::query()->whereNotNull('issued_at'),
                'issued_at',
                $range,
            );

            $mitraProductivity = Registration::query()
                ->join('mitras', 'mitras.id', '=', 'registrations.mitra_id')
                ->whereBetween('registrations.registered_at', [$range->from, $range->to])
                ->selectRaw('mitras.name AS label, COUNT(*) AS aggregate')
                ->groupBy('mitras.name')
                ->orderByDesc('aggregate')
                ->limit(8)
                ->get();

            $tukProductivity = Assessment::query()
                ->leftJoin('registrations', 'registrations.id', '=', 'assessments.registration_id')
                ->leftJoin('tuks', 'tuks.id', '=', 'registrations.tuk_id')
                ->whereBetween('assessments.created_at', [$range->from, $range->to])
                ->selectRaw("COALESCE(tuks.name, 'Belum ditentukan') AS label, COUNT(*) AS aggregate")
                ->groupBy('label')
                ->orderByDesc('aggregate')
                ->limit(8)
                ->get();

            $schemeDistribution = Registration::query()
                ->join('schemes', 'schemes.id', '=', 'registrations.scheme_id')
                ->whereBetween('registrations.registered_at', [$range->from, $range->to])
                ->selectRaw('schemes.name AS label, COUNT(*) AS aggregate')
                ->groupBy('schemes.name')
                ->orderByDesc('aggregate')
                ->limit(8)
                ->get();

            $certificatesByMitra = Certificate::query()
                ->join('registrations', 'registrations.id', '=', 'certificates.registration_id')
                ->whereBetween('certificates.issued_at', [$range->from, $range->to])
                ->selectRaw('registrations.mitra_id AS mitra_id, COUNT(*) AS aggregate')
                ->groupBy('registrations.mitra_id')
                ->pluck('aggregate', 'mitra_id');

            $mitraRows = Mitra::query()
                ->withCount(['registrations as registrations_count' => fn ($query) => $query
                    ->whereBetween('registered_at', [$range->from, $range->to])])
                ->orderByDesc('registrations_count')
                ->limit(8)
                ->get()
                ->map(fn (Mitra $mitra): array => [
                    'mitra' => $mitra->name,
                    'pendaftaran' => (int) $mitra->registrations_count,
                    'sertifikat' => (int) ($certificatesByMitra[$mitra->getKey()] ?? 0),
                    'status' => $this->badge($mitra->status),
                ])
                ->all();

            $assessmentsByTuk = Assessment::query()
                ->join('registrations', 'registrations.id', '=', 'assessments.registration_id')
                ->whereBetween('assessments.created_at', [$range->from, $range->to])
                ->whereNotNull('registrations.tuk_id')
                ->selectRaw('registrations.tuk_id AS tuk_id, COUNT(*) AS aggregate')
                ->groupBy('registrations.tuk_id')
                ->pluck('aggregate', 'tuk_id');

            $tukRows = Tuk::query()
                ->withCount(['assessmentSchedules as schedules_count' => fn ($query) => $query
                    ->whereBetween('assessment_date', [$range->from->toDateString(), $range->to->toDateString()])])
                ->orderByDesc('schedules_count')
                ->limit(8)
                ->get()
                ->map(fn (Tuk $tuk): array => [
                    'tuk' => $tuk->name,
                    'jadwal' => (int) $tuk->schedules_count,
                    'asesmen' => (int) ($assessmentsByTuk[$tuk->getKey()] ?? 0),
                    'status' => $this->badge($tuk->status),
                ])
                ->all();

            $pendingDecisions = CertificationDecision::query()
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
                'role' => 'direktur',
                'title' => 'Dashboard Direktur',
                'subtitle' => 'Ringkasan kinerja sertifikasi, mitra, TUK, asesor, dan hasil asesmen.',
                'range' => $range,
                'kpis' => [
                    $this->kpi('Total Peserta', Applicant::count(), 'bi-people-fill', 'primary'),
                    $this->kpi('Total Mitra', Mitra::count(), 'bi-buildings', 'primary'),
                    $this->kpi('Total TUK', Tuk::count(), 'bi-geo-alt', 'info'),
                    $this->kpi('Asesor Aktif', Assessor::query()->where('is_active', true)->count(), 'bi-person-badge', 'success'),
                    $this->kpi('Asesmen Selesai', $completedAssessments, 'bi-clipboard-check', 'success', $range->label),
                    $this->kpi('Sertifikat Diterbitkan', $issuedCertificates, 'bi-award-fill', 'success', $range->label),
                    $this->kpi('Persentase Kompeten', $competentPercentage.'%', 'bi-graph-up-arrow', 'success', $competent.' keputusan'),
                    $this->kpi('Persentase Belum Kompeten', $notCompetentPercentage.'%', 'bi-graph-down-arrow', 'warning', $notYetCompetent.' keputusan'),
                ],
                'charts' => [
                    $this->chart('Tren Sertifikasi Bulanan', 'line', $certificateTrend['labels'], [[
                        'label' => 'Sertifikat',
                        'data' => $certificateTrend['data'],
                        'fill' => true,
                    ]]),
                    $this->chart('Kompeten dan Belum Kompeten', 'doughnut', ['Kompeten', 'Belum Kompeten'], [[
                        'label' => 'Keputusan',
                        'data' => [$competent, $notYetCompetent],
                    ]], null, 'Belum ada keputusan pada periode ini.'),
                    $this->groupedChart('Produktivitas Mitra', 'bar', $mitraProductivity, 'Pendaftaran'),
                    $this->groupedChart('Produktivitas TUK', 'bar', $tukProductivity, 'Asesmen'),
                    $this->groupedChart('Distribusi Skema Sertifikasi', 'bar', $schemeDistribution, 'Pendaftaran'),
                ],
                'tables' => [
                    $this->table('Ringkasan Kinerja Mitra', [
                        'mitra' => 'Mitra',
                        'pendaftaran' => 'Pendaftaran',
                        'sertifikat' => 'Sertifikat',
                        'status' => 'Status',
                    ], $mitraRows),
                    $this->table('Ringkasan Kinerja TUK', [
                        'tuk' => 'TUK',
                        'jadwal' => 'Jadwal',
                        'asesmen' => 'Asesmen',
                        'status' => 'Status',
                    ], $tukRows),
                    $this->table('Keputusan Sertifikasi Menunggu', [
                        'nomor' => 'Nomor',
                        'peserta' => 'Peserta',
                        'status' => 'Status',
                        'tanggal' => 'Tanggal',
                    ], $pendingDecisions),
                ],
                'activities' => $this->activities($activities),
                'quick_actions' => [
                    $this->shortcut('Laporan Kinerja', 'bi-bar-chart-line', 'admin.reports.dashboard', 'reports.dashboard.view'),
                    $this->shortcut('Data Mitra', 'bi-building', 'mitras.index', 'mitras.view'),
                    $this->shortcut('Data TUK', 'bi-geo-alt', 'tuks.index', 'tuks.view'),
                    $this->shortcut('Data Asesor', 'bi-person-badge', 'assessors.index', 'assessors.view'),
                    $this->shortcut('Keputusan Sertifikasi', 'bi-check2-square', 'certification-decisions.index', 'certification-decision.view'),
                    $this->shortcut('Sertifikat', 'bi-award', 'certificates.index', 'certificates.view'),
                ],
            ];
        });
    }
}
