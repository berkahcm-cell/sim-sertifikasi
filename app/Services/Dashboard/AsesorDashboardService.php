<?php

namespace App\Services\Dashboard;

use App\Enums\AssessmentStatus;
use App\Enums\RecommendationStatus;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessorRecommendation;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\Scheduling\Models\ScheduleAssessor;

class AsesorDashboardService extends DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function data(User $user, DateRange $range): array
    {
        return $this->remember($user, 'asesor', $range, function () use ($user, $range): array {
            $asesor = $user->assessor;
            $assessorId = $asesor?->getKey();
            $today = now((string) config('app.timezone', 'Asia/Jakarta'))->startOfDay();
            $schedules = $this->dataScope->schedules($user);
            $assessments = $this->dataScope->assessments($user);

            $totalAssignments = $assessorId
                ? ScheduleAssessor::query()->where('assessor_id', $assessorId)->count()
                : 0;
            $todaySchedules = (clone $schedules)->whereDate('assessment_date', $today->toDateString())->count();
            $upcomingSchedules = $range->to->greaterThanOrEqualTo($today)
                ? (clone $schedules)
                    ->whereDate('assessment_date', '>', $today->toDateString())
                    ->whereDate('assessment_date', '<=', $range->to->toDateString())
                    ->count()
                : 0;

            $notStarted = (clone $assessments)
                ->where('status', AssessmentStatus::NotStarted->value)
                ->whereBetween('created_at', [$range->from, $range->to])
                ->count();
            $inProgress = (clone $assessments)
                ->where('status', AssessmentStatus::InProgress->value)
                ->whereBetween('created_at', [$range->from, $range->to])
                ->count();
            $waitingCompletion = (clone $assessments)
                ->whereIn('status', [AssessmentStatus::Submitted->value, AssessmentStatus::Reviewed->value])
                ->whereBetween('created_at', [$range->from, $range->to])
                ->count();
            $completed = (clone $assessments)
                ->where('status', AssessmentStatus::Closed->value)
                ->whereBetween('created_at', [$range->from, $range->to])
                ->count();

            $assignmentTrend = $this->monthlySeries(
                AssessmentSchedule::query()->when(
                    $assessorId,
                    fn ($query) => $query->whereHas('scheduleAssessors', fn ($scheduleAssessor) => $scheduleAssessor
                        ->where('assessor_id', $assessorId)),
                    fn ($query) => $query->whereRaw('1 = 0'),
                ),
                'assessment_date',
                $range,
            );

            $recommendationDistribution = $assessorId
                ? $this->enumDistribution(
                    AssessorRecommendation::query()
                        ->where('assessor_id', $assessorId)
                        ->whereBetween('created_at', [$range->from, $range->to]),
                    'recommendation',
                    RecommendationStatus::cases(),
                )
                : ['labels' => [], 'data' => []];

            $schemeDistribution = $assessorId
                ? Assessment::query()
                    ->where('assessor_id', $assessorId)
                    ->join('registrations', 'registrations.id', '=', 'assessments.registration_id')
                    ->join('schemes', 'schemes.id', '=', 'registrations.scheme_id')
                    ->whereBetween('assessments.created_at', [$range->from, $range->to])
                    ->selectRaw('schemes.name AS label, COUNT(*) AS aggregate')
                    ->groupBy('schemes.name')
                    ->orderByDesc('aggregate')
                    ->limit(8)
                    ->get()
                : collect();

            $nearestSchedules = (clone $schedules)
                ->with(['scheme:id,name', 'tuk:id,name'])
                ->withCount('scheduleApplicants')
                ->whereDate('assessment_date', '>=', $today->toDateString())
                ->orderBy('assessment_date')
                ->limit(8)
                ->get()
                ->map(fn (AssessmentSchedule $schedule): array => [
                    'tanggal' => $this->date($schedule->assessment_date),
                    'waktu' => substr((string) $schedule->start_time, 0, 5).' - '.substr((string) $schedule->end_time, 0, 5),
                    'tuk' => $schedule->tuk?->name ?? '-',
                    'skema' => $schedule->scheme?->name ?? '-',
                    'peserta' => (string) $schedule->schedule_applicants_count,
                ])
                ->all();

            $assignedApplicants = $assessorId
                ? ScheduleApplicant::query()
                    ->with(['applicant:id,name', 'schedule.scheme:id,name'])
                    ->whereHas('schedule.scheduleAssessors', fn ($query) => $query
                        ->where('assessor_id', $assessorId))
                    ->whereHas('schedule', fn ($query) => $query
                        ->whereBetween('assessment_date', [$range->fromDate(), $range->toDate()]))
                    ->latest('created_at')
                    ->limit(8)
                    ->get()
                    ->map(fn (ScheduleApplicant $row): array => [
                        'peserta' => $row->applicant?->name ?? '-',
                        'skema' => $row->schedule?->scheme?->name ?? '-',
                        'tanggal' => $this->date($row->schedule?->assessment_date),
                        'status' => $this->badge($row->status),
                    ])
                    ->all()
                : [];

            $pendingAssessments = (clone $assessments)
                ->with(['registration.applicant:id,name', 'registration.scheme:id,name'])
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
                    'status' => $this->badge($assessment->status),
                    'tanggal' => $this->date($assessment->created_at),
                ])
                ->all();

            $recommendations = $assessorId
                ? AssessorRecommendation::query()
                    ->with(['assessment.registration.applicant:id,name'])
                    ->where('assessor_id', $assessorId)
                    ->latest('created_at')
                    ->limit(8)
                    ->get()
                    ->map(fn (AssessorRecommendation $row): array => [
                        'peserta' => $row->assessment?->registration?->applicant?->name ?? '-',
                        'rekomendasi' => $this->badge($row->recommendation),
                        'tanggal' => $this->date($row->submitted_at ?? $row->created_at),
                    ])
                    ->all()
                : [];

            $activities = (clone $assessments)
                ->with(['registration.applicant:id,name'])
                ->latest('updated_at')
                ->limit(6)
                ->get()
                ->map(fn (Assessment $assessment): array => [
                    'title' => 'Asesmen '.($assessment->registration?->registration_number ?? ''),
                    'description' => ($assessment->registration?->applicant?->name ?? 'Peserta').' — '.$assessment->status->label(),
                    'time' => $this->dateTime($assessment->updated_at),
                    'icon' => 'bi-clipboard2-check',
                    'variant' => 'info',
                ])
                ->all();

            return [
                'role' => 'asesor',
                'title' => 'Dashboard Asesor',
                'subtitle' => $assessorId
                    ? 'Penugasan, jadwal, dan asesmen untuk '.$asesor->name.'.'
                    : 'Akun belum terhubung ke data asesor. Penugasan tidak tersedia.',
                'range' => $range,
                'kpis' => [
                    $this->kpi('Total Penugasan', $totalAssignments, 'bi-person-check', 'primary'),
                    $this->kpi('Jadwal Hari Ini', $todaySchedules, 'bi-calendar-day', 'info'),
                    $this->kpi('Jadwal Mendatang', $upcomingSchedules, 'bi-calendar-event', 'primary'),
                    $this->kpi('Asesmen Belum Dimulai', $notStarted, 'bi-hourglass', 'secondary'),
                    $this->kpi('Asesmen Berlangsung', $inProgress, 'bi-play-circle', 'info'),
                    $this->kpi('Menunggu Penyelesaian', $waitingCompletion, 'bi-hourglass-split', 'warning'),
                    $this->kpi('Asesmen Selesai', $completed, 'bi-check2-circle', 'success'),
                ],
                'charts' => [
                    $this->chart('Penugasan per Bulan', 'line', $assignmentTrend['labels'], [[
                        'label' => 'Penugasan',
                        'data' => $assignmentTrend['data'],
                        'fill' => true,
                    ]]),
                    $this->chart('Hasil Rekomendasi K/BK', 'doughnut', $recommendationDistribution['labels'], [[
                        'label' => 'Rekomendasi',
                        'data' => $recommendationDistribution['data'],
                    ]], null, 'Belum ada rekomendasi pada periode ini.'),
                    $this->groupedChart('Distribusi Asesmen per Skema', 'bar', $schemeDistribution, 'Asesmen'),
                ],
                'tables' => [
                    $this->table('Jadwal Asesmen Terdekat', [
                        'tanggal' => 'Tanggal',
                        'waktu' => 'Waktu',
                        'tuk' => 'TUK',
                        'skema' => 'Skema',
                        'peserta' => 'Peserta',
                    ], $nearestSchedules),
                    $this->table('Asesi yang Ditugaskan', [
                        'peserta' => 'Peserta',
                        'skema' => 'Skema',
                        'tanggal' => 'Tanggal',
                        'status' => 'Status',
                    ], $assignedApplicants),
                    $this->table('Asesmen yang Perlu Diselesaikan', [
                        'peserta' => 'Peserta',
                        'skema' => 'Skema',
                        'status' => 'Status',
                        'tanggal' => 'Tanggal',
                    ], $pendingAssessments),
                    $this->table('Riwayat Rekomendasi', [
                        'peserta' => 'Peserta',
                        'rekomendasi' => 'Rekomendasi',
                        'tanggal' => 'Tanggal',
                    ], $recommendations),
                ],
                'activities' => $this->activities($activities),
                'quick_actions' => [
                    $this->shortcut('Jadwal Saya', 'bi-calendar3', 'assessment-schedules.index', 'assessment-schedule.view'),
                    $this->shortcut('Daftar Asesi', 'bi-people', 'applicants.index', 'applicants.view'),
                    $this->shortcut('Instrumen Asesmen', 'bi-clipboard2-check', 'assessment-instruments.index', 'assessment-instrument.view'),
                    $this->shortcut('Bukti Asesmen', 'bi-folder2-open', 'assessment-executions.my.index', 'assessment-execution.view-assigned'),
                    $this->shortcut('Hasil Asesmen', 'bi-clipboard-data', 'assessment-results.my.index', 'assessment-result.view-assigned'),
                ],
            ];
        });
    }
}
