<?php

namespace App\Modules\PhysicalCertificationAdministration\Services;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentChecklist;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentRecord;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalReportPackage;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentStatus;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentType;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class PhysicalDashboardService
{
    public function __construct(private readonly PhysicalAdminScopeService $scope) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function data(User $user, array $filters): array
    {
        $timezone = config('sim_serti.physical_admin.timezone', 'Asia/Jakarta');
        $today = CarbonImmutable::now($timezone)->toDateString();

        $scheduleBase = $this->scope->applyScheduleFilters($this->scope->schedules($user), $filters);

        $activitiesTotal = (clone $scheduleBase)->count();
        $completed = (clone $scheduleBase)->where('status', 'completed')->count();
        $ongoing = (clone $scheduleBase)->where(function (Builder $q) use ($today): void {
            $q->where('status', 'in_progress')
                ->orWhere(function (Builder $sub) use ($today): void {
                    $sub->whereDate('assessment_date', $today)
                        ->whereNotIn('status', ['completed', 'cancelled', 'draft', 'unscheduled']);
                });
        })->count();
        $upcoming = (clone $scheduleBase)->whereDate('assessment_date', '>', $today)
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->count();

        $documents = $this->scope->documents($user)
            ->whereHas('schedule', fn (Builder $q) => $this->scope->applyScheduleFilters($q, $filters));
        if (! empty($filters['document_status'])) {
            $documents->where('status', $filters['document_status']);
        }

        $existingDocs = (clone $documents)->where('status', '!=', DocumentStatus::Cancelled->value)->count();
        $notCreated = max(0, ($activitiesTotal * count(DocumentType::cases())) - $existingDocs);
        $waitingReview = (clone $documents)->where('status', DocumentStatus::UnderReview->value)->count();
        $waitingApproval = (clone $documents)->where('status', DocumentStatus::Approved->value)->count();
        $final = (clone $documents)->whereIn('status', DocumentStatus::finalValues())->count();
        $needRevision = (clone $documents)->where('status', DocumentStatus::NeedRevision->value)->count();
        $draft = (clone $documents)->where('status', DocumentStatus::Draft->value)->count();

        $packagesBase = $this->scope->packages($user)
            ->whereHas('schedule', fn (Builder $q) => $this->scope->applyScheduleFilters($q, $filters));
        $packagesTotal = (clone $packagesBase)->count();
        $packagesFinal = (clone $packagesBase)->whereIn('status', ['final', 'archived'])->count();
        $incompletePackages = (clone $packagesBase)->where('status', 'draft')->get(['warnings'])->filter(fn (PhysicalReportPackage $p) => ! empty($p->warnings))->count();
        $readyPackages = (clone $packagesBase)->where('status', 'draft')->get(['warnings'])->filter(fn (PhysicalReportPackage $p) => empty($p->warnings))->count();

        $checklists = $this->scope->checklists($user)
            ->whereHas('schedule', fn (Builder $q) => $this->scope->applyScheduleFilters($q, $filters))
            ->with('items')
            ->get();
        $incompleteChecklists = $checklists->filter(fn (PhysicalDocumentChecklist $c) => ! $c->isComplete())->count();

        $byType = (clone $documents)->selectRaw('document_type, count(*) as total')->groupBy('document_type')->pluck('total', 'document_type')->all();
        $byStatus = (clone $documents)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all();

        $recentActivities = $this->scope->applyScheduleFilters($this->scope->schedules($user), $filters)
            ->with(['scheme', 'tuk', 'mitra'])
            ->orderByDesc('assessment_date')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $recentDocuments = $this->scope->documents($user)
            ->whereHas('schedule', fn (Builder $q) => $this->scope->applyScheduleFilters($q, $filters))
            ->with(['schedule', 'tuk', 'scheme', 'creator'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return [
            'periodLabel' => $this->periodLabel($filters),
            'stats' => [
                ['key' => 'activities_total', 'label' => 'Total Kegiatan', 'value' => $activitiesTotal, 'icon' => 'bi-calendar3', 'variant' => 'primary'],
                ['key' => 'upcoming', 'label' => 'Akan Datang', 'value' => $upcoming, 'icon' => 'bi-calendar-event', 'variant' => 'info'],
                ['key' => 'ongoing', 'label' => 'Sedang Berlangsung', 'value' => $ongoing, 'icon' => 'bi-hourglass-split', 'variant' => 'warning'],
                ['key' => 'completed', 'label' => 'Selesai', 'value' => $completed, 'icon' => 'bi-check2-circle', 'variant' => 'success'],
                ['key' => 'docs_not_created', 'label' => 'Dokumen Belum Dibuat', 'value' => $notCreated, 'icon' => 'bi-file-earmark-plus', 'variant' => 'secondary'],
                ['key' => 'docs_waiting_review', 'label' => 'Menunggu Pemeriksaan', 'value' => $waitingReview, 'icon' => 'bi-search', 'variant' => 'warning'],
                ['key' => 'docs_waiting_approval', 'label' => 'Menunggu Persetujuan', 'value' => $waitingApproval, 'icon' => 'bi-patch-check', 'variant' => 'info'],
                ['key' => 'docs_final', 'label' => 'Dokumen Final', 'value' => $final, 'icon' => 'bi-file-earmark-check', 'variant' => 'success'],
                ['key' => 'incomplete_packages', 'label' => 'Paket Laporan Belum Lengkap', 'value' => $incompletePackages, 'icon' => 'bi-folder-x', 'variant' => 'danger'],
                ['key' => 'ready_packages', 'label' => 'Paket Siap Cetak', 'value' => $readyPackages, 'icon' => 'bi-printer', 'variant' => 'success'],
            ],
            'documents' => [
                'total' => (clone $documents)->count(),
                'draft' => $draft,
                'need_revision' => $needRevision,
                'waiting_review' => $waitingReview,
                'waiting_approval' => $waitingApproval,
                'final' => $final,
                'by_type' => $byType,
                'by_status' => $byStatus,
            ],
            'packages' => [
                'total' => $packagesTotal,
                'final' => $packagesFinal,
                'incomplete' => $incompletePackages,
                'ready' => $readyPackages,
            ],
            'checklists' => [
                'total' => $checklists->count(),
                'incomplete' => $incompleteChecklists,
            ],
            'recentActivities' => $recentActivities,
            'recentDocuments' => $recentDocuments,
        ];
    }

    /** @param array<string, mixed> $filters */
    private function periodLabel(array $filters): string
    {
        if (! empty($filters['period_from']) || ! empty($filters['period_to'])) {
            return 'Periode '.($filters['period_from'] ?? '...').' s.d. '.($filters['period_to'] ?? '...');
        }

        $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        if (! empty($filters['month'])) {
            return ($months[(int) $filters['month']] ?? $filters['month']).' '.($filters['year'] ?? '');
        }

        return 'Tahun '.($filters['year'] ?? now()->format('Y'));
    }
}
