<?php

namespace App\Services\Dashboard;

use App\Enums\Apl02Status;
use App\Enums\AssessmentStatus;
use App\Enums\CertificateStatus;
use App\Enums\DecisionStatus;
use App\Enums\FormStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ScheduleStatus;
use App\Models\User;
use App\Modules\WhatsAppNotification\Services\CertificationProgressService;
use App\Support\Navigation\ModuleRegistry;
use App\Support\Rbac\DataScope;
use Illuminate\Support\Carbon;

/**
 * Menyusun ringkasan dashboard modular dari data aktual dan registry modul.
 *
 * Seluruh statistik dan progres memakai DataScope sehingga role mitra, TUK,
 * asesor, dan asesi tidak pernah melihat data di luar kewenangannya.
 */
class DashboardOverviewService
{
    public function __construct(
        private readonly DataScope $dataScope,
        private readonly ModuleRegistry $registry,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function for(User $user): array
    {
        return [
            'welcome' => $this->welcome($user),
            'stats' => $this->stats($user),
            'module_groups' => $this->moduleGroups($user),
            'certification_progress' => $this->certificationProgress($user),
            'module_search_url' => route('dashboard.modules.search'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function welcome(User $user): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $hour = (int) $now->format('G');
        $greeting = match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 19 => 'Selamat sore',
            default => 'Selamat malam',
        };

        return [
            'greeting' => $greeting,
            'name' => $user->name,
            'role' => $user->roleLabel(),
            'description' => 'Pantau ringkasan data, progres sertifikasi, dan modul kerja sesuai kewenangan Anda.',
            'date' => $this->indonesianDate($now),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function stats(User $user): array
    {
        $applicants = $this->dataScope->applicants($user)->count();

        $registrations = $this->dataScope->registrations($user)
            ->whereNotIn('status', [
                RegistrationStatus::Rejected->value,
                RegistrationStatus::Withdrawn->value,
            ])
            ->count();

        $ongoingAssessments = $this->dataScope->assessments($user)
            ->whereIn('status', [
                AssessmentStatus::Preparation->value,
                AssessmentStatus::InProgress->value,
                AssessmentStatus::Documentation->value,
                AssessmentStatus::Submitted->value,
                AssessmentStatus::ReturnedForCorrection->value,
                AssessmentStatus::Reviewed->value,
            ])
            ->count();

        $certificates = $this->dataScope->certificates($user)
            ->where('status', CertificateStatus::Issued->value)
            ->count();

        return [
            [
                'label' => 'Total Asesi',
                'value' => $applicants,
                'icon' => 'bi-people',
                'variant' => 'primary',
                'hint' => 'Data asesi dalam lingkup akses Anda.',
            ],
            [
                'label' => 'Pendaftaran Aktif',
                'value' => $registrations,
                'icon' => 'bi-clipboard-check',
                'variant' => 'info',
                'hint' => 'Pendaftaran yang tidak ditolak atau ditarik.',
            ],
            [
                'label' => 'Uji Kompetensi Berlangsung',
                'value' => $ongoingAssessments,
                'icon' => 'bi-hourglass-split',
                'variant' => 'warning',
                'hint' => 'Asesmen yang sedang dalam proses pelaksanaan.',
            ],
            [
                'label' => 'Sertifikat Terbit',
                'value' => $certificates,
                'icon' => 'bi-award',
                'variant' => 'success',
                'hint' => 'Sertifikat berstatus terbit.',
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function moduleGroups(User $user): array
    {
        $groups = $this->registry->groupsFor($user);

        $pendingRegistrations = null;
        $ongoingAssessments = null;
        $pendingDecisions = null;

        foreach ($groups as $index => $group) {
            $badge = null;

            if ($group['slug'] === 'pendaftaran-sertifikasi') {
                $pendingRegistrations ??= $this->dataScope->registrations($user)
                    ->whereIn('status', [
                        RegistrationStatus::Submitted->value,
                        RegistrationStatus::UnderReview->value,
                        RegistrationStatus::Revision->value,
                    ])
                    ->count();
                $badge = $pendingRegistrations > 0 ? $pendingRegistrations.' perlu ditindaklanjuti' : null;
            }

            if ($group['slug'] === 'pelaksanaan-asesmen') {
                $ongoingAssessments ??= $this->dataScope->assessments($user)
                    ->whereIn('status', [
                        AssessmentStatus::Preparation->value,
                        AssessmentStatus::InProgress->value,
                        AssessmentStatus::Documentation->value,
                        AssessmentStatus::Submitted->value,
                        AssessmentStatus::Reviewed->value,
                    ])
                    ->count();
                $badge = $ongoingAssessments > 0 ? $ongoingAssessments.' berlangsung' : null;
            }

            if ($group['slug'] === 'keputusan-sertifikat') {
                $pendingDecisions ??= $this->dataScope->certificationDecisions($user)
                    ->where('status', DecisionStatus::Pending->value)
                    ->count();
                $badge = $pendingDecisions > 0 ? $pendingDecisions.' menunggu keputusan' : null;
            }

            $groups[$index]['badge'] = $badge;
        }

        return $groups;
    }

    /**
     * @return array<string, mixed>
     */
    private function certificationProgress(User $user): array
    {
        $registrations = $this->dataScope->registrations($user);
        $total = (clone $registrations)->count();

        $counts = [
            'pendaftaran' => $total,
            'apl01' => (clone $registrations)
                ->whereHas('apl01Form', fn ($query) => $query->whereIn('status', [
                    FormStatus::Approved->value,
                    FormStatus::Verified->value,
                ]))
                ->count(),
            'verifikasi_administrasi' => (clone $registrations)
                ->where('status', RegistrationStatus::Verified->value)
                ->count(),
            'apl02' => (clone $registrations)
                ->whereHas('apl02Form', fn ($query) => $query->where('status', Apl02Status::Accepted->value))
                ->count(),
            'penjadwalan' => (clone $registrations)
                ->whereHas('scheduleApplicants.schedule', fn ($query) => $query->where('status', '!=', ScheduleStatus::Cancelled->value))
                ->count(),
            'penugasan_asesor' => (clone $registrations)
                ->where(function ($query): void {
                    $query->whereHas('scheduleApplicants.schedule.scheduleAssessors')
                        ->orWhereHas('assessments', fn ($assessment) => $assessment->whereNotNull('assessor_id'));
                })
                ->count(),
            'pelaksanaan_asesmen' => (clone $registrations)
                ->whereHas('assessments', fn ($query) => $query->whereIn('status', [
                    AssessmentStatus::Completed->value,
                    AssessmentStatus::Reviewed->value,
                    AssessmentStatus::Closed->value,
                ]))
                ->count(),
            'rekomendasi_asesor' => (clone $registrations)
                ->whereHas('assessments.recommendation')
                ->count(),
            'keputusan_sertifikasi' => (clone $registrations)
                ->whereHas('decisions', fn ($query) => $query->whereIn('status', [
                    DecisionStatus::Competent->value,
                    DecisionStatus::NotYetCompetent->value,
                ]))
                ->count(),
            'penerbitan_sertifikat' => (clone $registrations)
                ->whereHas('certificates', fn ($query) => $query->where('status', CertificateStatus::Issued->value))
                ->count(),
        ];

        $steps = [];
        $completedSteps = 0;

        foreach (CertificationProgressService::STEPS as $key => $label) {
            $count = (int) ($counts[$key] ?? 0);
            $done = $total > 0 && $count >= $total;
            $active = ! $done && $count > 0;

            if ($done) {
                $completedSteps++;
            }

            $steps[] = [
                'key' => $key,
                'label' => $label,
                'status' => $done ? 'done' : ($active ? 'current' : 'pending'),
                'detail' => $total > 0
                    ? $count.' dari '.$total.' pendaftaran'
                    : 'Belum ada pendaftaran dalam lingkup akses.',
            ];
        }

        $percent = $total > 0
            ? (int) round((array_sum($counts) / ($total * count($counts))) * 100)
            : 0;

        return [
            'title' => 'Progres Sertifikasi',
            'subtitle' => 'Ringkasan 10 tahapan sertifikasi berdasarkan data aktual.',
            'steps' => $steps,
            'total' => $total,
            'completed_steps' => $completedSteps,
            'percent' => max(0, min(100, $percent)),
        ];
    }

    private function indonesianDate(Carbon $date): string
    {
        $days = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return sprintf(
            '%s, %d %s %d',
            $days[$date->dayOfWeek] ?? '',
            $date->day,
            $months[$date->month] ?? '',
            $date->year,
        );
    }
}
