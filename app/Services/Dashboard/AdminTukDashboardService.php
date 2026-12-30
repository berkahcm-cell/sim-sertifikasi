<?php

namespace App\Services\Dashboard;

use App\Enums\AssessmentStatus;
use App\Enums\CompetencyResult;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\Scheduling\Models\ScheduleAssessor;

class AdminTukDashboardService extends DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function data(User $user, DateRange $range): array
    {
        return $this->remember($user, 'admin_tuk', $range, function () use ($user, $range): array {
            $tukId = $user->tuk_id;
            $today = now((string) config('app.timezone', 'Asia/Jakarta'))->startOfDay();
            $schedules = $this->dataScope->schedules($user);

            $totalSchedules = (clone $schedules)
                ->whereBetween('assessment_date', [$range->fromDate(), $range->toDate()])
                ->count();
            $todaySchedules = (clone $schedules)->whereDate('assessment_date', $today->toDateString())->count();
            $upcomingSchedules = $range->to->greaterThanOrEqualTo($today)
                ? (clone $schedules)
                    ->whereDate('assessment_date', '>', $today->toDateString())
                    ->whereDate('assessment_date', '<=', $range->to->toDateString())
                    ->count()
                : 0;

            $participants = $tukId
                ? ScheduleApplicant::query()
                    ->whereHas('schedule', fn ($query) => $query->where('tuk_id', $tukId)
                        ->whereBetween('assessment_date', [$range->fromDate(), $range->toDate()]))
                    ->distinct()
                    ->count('applicant_id')
                : 0;

            $assignedAssessors = $tukId
                ? ScheduleAssessor::query()
                    ->whereHas('schedule', fn ($query) => $query->where('tuk_id', $tukId)
                        ->whereBetween('assessment_date', [$range->fromDate(), $range->toDate()]))
                    ->distinct()
                    ->count('assessor_id')
                : 0;

            $inProgress = $tukId
                ? Assessment::query()
                    ->whereHas('schedule', fn ($query) => $query->where('tuk_id', $tukId))
                    ->where('status', AssessmentStatus::InProgress->value)
                    ->whereBetween('created_at', [$range->from, $range->to])
                    ->count()
                : 0;
            $completed = $tukId
                ? Assessment::query()
                    ->whereHas('schedule', fn ($query) => $query->where('tuk_id', $tukId))
                    ->where('status', AssessmentStatus::Closed->value)
                    ->whereBetween('created_at', [$range->from, $range->to])
                    ->count()
                : 0;
            $results = $tukId
                ? AssessmentResult::query()
                    ->whereHas('assessment.schedule', fn ($query) => $query->where('tuk_id', $tukId))
                    ->whereBetween('assessed_at', [$range->from, $range->to])
                    ->count()
                : 0;

            $assessmentTrend = $this->monthlySeries(
                Assessment::query()->when($tukId, fn ($query) => $query
                    ->whereHas('schedule', fn ($schedule) => $schedule->where('tuk_id', $tukId))),
                'created_at',
                $range,
            );
            $scheduleTrend = $this->monthlySeries(clone $schedules, 'assessment_date', $range);

            $schemeDistribution = $tukId
                ? Registration::query()
                    ->join('schemes', 'schemes.id', '=', 'registrations.scheme_id')
                    ->where('registrations.tuk_id', $tukId)
                    ->whereBetween('registrations.registered_at', [$range->from, $range->to])
                    ->selectRaw('schemes.name AS label, COUNT(*) AS aggregate')
                    ->groupBy('schemes.name')
                    ->orderByDesc('aggregate')
                    ->limit(8)
                    ->get()
                : collect();

            $resultDistribution = $tukId
                ? $this->enumDistribution(
                    AssessmentResult::query()
                        ->whereHas('assessment.schedule', fn ($query) => $query->where('tuk_id', $tukId))
                        ->whereBetween('assessed_at', [$range->from, $range->to]),
                    'result',
                    CompetencyResult::cases(),
                )
                : ['labels' => ['Kompeten', 'Belum Kompeten'], 'data' => [0, 0]];

            $todayRows = (clone $schedules)
                ->with(['scheme:id,name', 'tuk:id,name'])
                ->withCount('scheduleApplicants')
                ->whereDate('assessment_date', $today->toDateString())
                ->orderBy('start_time')
                ->limit(8)
                ->get()
                ->map(fn (AssessmentSchedule $schedule): array => [
                    'waktu' => substr((string) $schedule->start_time, 0, 5).' - '.substr((string) $schedule->end_time, 0, 5),
                    'skema' => $schedule->scheme?->name ?? '-',
                    'peserta' => (string) $schedule->schedule_applicants_count,
                    'status' => $this->badge($schedule->status),
                ])
                ->all();

            $upcomingRows = (clone $schedules)
                ->with(['scheme:id,name'])
                ->withCount('scheduleApplicants')
                ->whereDate('assessment_date', '>', $today->toDateString())
                ->when($range->to->greaterThanOrEqualTo($today), fn ($query) => $query
                    ->whereDate('assessment_date', '<=', $range->to->toDateString()))
                ->orderBy('assessment_date')
                ->limit(8)
                ->get()
                ->map(fn (AssessmentSchedule $schedule): array => [
                    'tanggal' => $this->date($schedule->assessment_date),
                    'waktu' => substr((string) $schedule->start_time, 0, 5).' - '.substr((string) $schedule->end_time, 0, 5),
                    'skema' => $schedule->scheme?->name ?? '-',
                    'peserta' => (string) $schedule->schedule_applicants_count,
                    'status' => $this->badge($schedule->status),
                ])
                ->all();

            $participantRows = $tukId
                ? ScheduleApplicant::query()
                    ->with(['applicant:id,name', 'schedule.scheme:id,name'])
                    ->whereHas('schedule', fn ($query) => $query->where('tuk_id', $tukId)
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

            $assessorRows = $tukId
                ? ScheduleAssessor::query()
                    ->with(['assessor:id,name', 'schedule.scheme:id,name'])
                    ->whereHas('schedule', fn ($query) => $query->where('tuk_id', $tukId)
                        ->whereBetween('assessment_date', [$range->fromDate(), $range->toDate()]))
                    ->latest('assigned_at')
                    ->limit(8)
                    ->get()
                    ->map(fn (ScheduleAssessor $row): array => [
                        'asesor' => $row->assessor?->name ?? '-',
                        'peran' => $this->badge($row->role?->value ?? 'member', $row->roleLabel()),
                        'skema' => $row->schedule?->scheme?->name ?? '-',
                        'tanggal' => $this->date($row->schedule?->assessment_date),
                    ])
                    ->all()
                : [];

            $activities = (clone $schedules)
                ->with('scheme:id,name')
                ->latest('created_at')
                ->limit(6)
                ->get()
                ->map(fn (AssessmentSchedule $schedule): array => [
                    'title' => 'Jadwal '.$schedule->schedule_number,
                    'description' => ($schedule->scheme?->name ?? 'Skema').' — '.$schedule->status->label(),
                    'time' => $this->dateTime($schedule->created_at),
                    'icon' => 'bi-calendar-event',
                    'variant' => 'info',
                ])
                ->all();

            return [
                'role' => 'admin_tuk',
                'title' => 'Dashboard Admin TUK',
                'subtitle' => $tukId
                    ? 'Operasional jadwal, peserta, asesor, dan asesmen untuk '.$user->tuk?->name.'.'
                    : 'Akun belum terhubung ke TUK. Data operasional tidak tersedia.',
                'range' => $range,
                'kpis' => [
                    $this->kpi('Jumlah Jadwal', $totalSchedules, 'bi-calendar3', 'primary', $range->label),
                    $this->kpi('Jadwal Hari Ini', $todaySchedules, 'bi-calendar-day', 'info'),
                    $this->kpi('Jadwal Mendatang', $upcomingSchedules, 'bi-calendar-event', 'primary'),
                    $this->kpi('Jumlah Peserta', $participants, 'bi-people-fill', 'success'),
                    $this->kpi('Asesor Bertugas', $assignedAssessors, 'bi-person-badge', 'warning'),
                    $this->kpi('Asesmen Berlangsung', $inProgress, 'bi-play-circle', 'info'),
                    $this->kpi('Asesmen Selesai', $completed, 'bi-check2-circle', 'success'),
                    $this->kpi('Jumlah Hasil Asesmen', $results, 'bi-clipboard-data', 'primary'),
                ],
                'charts' => [
                    $this->chart('Asesmen per Bulan', 'line', $assessmentTrend['labels'], [[
                        'label' => 'Asesmen',
                        'data' => $assessmentTrend['data'],
                        'fill' => true,
                    ]]),
                    $this->groupedChart('Jumlah Peserta per Skema', 'bar', $schemeDistribution, 'Peserta'),
                    $this->chart('Hasil Asesmen', 'doughnut', $resultDistribution['labels'], [[
                        'label' => 'Hasil',
                        'data' => $resultDistribution['data'],
                    ]], null, 'Belum ada hasil asesmen pada periode ini.'),
                    $this->chart('Aktivitas TUK', 'bar', $scheduleTrend['labels'], [[
                        'label' => 'Jadwal',
                        'data' => $scheduleTrend['data'],
                    ]]),
                ],
                'tables' => [
                    $this->table('Jadwal Hari Ini', [
                        'waktu' => 'Waktu',
                        'skema' => 'Skema',
                        'peserta' => 'Peserta',
                        'status' => 'Status',
                    ], $todayRows, 'Tidak ada jadwal asesmen hari ini.'),
                    $this->table('Jadwal Mendatang', [
                        'tanggal' => 'Tanggal',
                        'waktu' => 'Waktu',
                        'skema' => 'Skema',
                        'peserta' => 'Peserta',
                        'status' => 'Status',
                    ], $upcomingRows, 'Belum ada jadwal mendatang pada periode ini.'),
                    $this->table('Peserta Terdaftar', [
                        'peserta' => 'Peserta',
                        'skema' => 'Skema',
                        'tanggal' => 'Tanggal',
                        'status' => 'Status',
                    ], $participantRows),
                    $this->table('Asesor yang Bertugas', [
                        'asesor' => 'Asesor',
                        'peran' => 'Peran',
                        'skema' => 'Skema',
                        'tanggal' => 'Tanggal',
                    ], $assessorRows),
                ],
                'activities' => $this->activities($activities),
                'quick_actions' => [
                    $this->shortcut('Jadwal Asesmen', 'bi-calendar3', 'assessment-schedules.index', 'assessment-schedule.view'),
                    $this->shortcut('Peserta', 'bi-people', 'applicants.index', 'applicants.view'),
                    $this->shortcut('Asesor', 'bi-person-badge', 'assessors.index', 'assessors.view'),
                    $this->shortcut(
                        'Data Fasilitas TUK',
                        'bi-tools',
                        $tukId ? 'tuks.facilities.index' : 'tuks.index',
                        'tuks.view',
                        $tukId ? ['tuk' => $tukId] : [],
                    ),
                    $this->shortcut(
                        'Dokumen TUK',
                        'bi-folder2-open',
                        $tukId ? 'tuks.documents.index' : 'tuks.index',
                        'tuks.view',
                        $tukId ? ['tuk' => $tukId] : [],
                    ),
                ],
            ];
        });
    }
}
