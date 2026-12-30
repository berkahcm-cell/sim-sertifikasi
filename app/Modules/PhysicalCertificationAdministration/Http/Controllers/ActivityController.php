<?php

namespace App\Modules\PhysicalCertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentChecklist;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentRecord;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalReportPackage;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalAdminScopeService;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalSourceDataService;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentStatus;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class ActivityController extends Controller
{
    public function index(Request $request, PhysicalAdminScopeService $scope): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($scope->isAllowed($user), 403);

        $filters = $scope->filters($user, $request->query());
        $activities = $scope->applyScheduleFilters($scope->schedules($user), $filters)
            ->with(['scheme', 'tuk', 'mitra', 'creator'])
            ->withCount(['scheduleApplicants', 'assessments'])
            ->orderByDesc('assessment_date')
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.physical_admin.per_page', 20))
            ->withQueryString();

        $scheduleIds = $activities->getCollection()->pluck('id')->all();
        $documentCounts = PhysicalDocumentRecord::query()
            ->whereIn('assessment_schedule_id', $scheduleIds)
            ->selectRaw('assessment_schedule_id, count(*) as total, sum(case when status in (\'final\',\'printed\',\'archived\') then 1 else 0 end) as final_total')
            ->groupBy('assessment_schedule_id')
            ->get()
            ->keyBy('assessment_schedule_id');
        $packageCounts = PhysicalReportPackage::query()
            ->whereIn('assessment_schedule_id', $scheduleIds)
            ->selectRaw('assessment_schedule_id, count(*) as total')
            ->groupBy('assessment_schedule_id')
            ->get()
            ->keyBy('assessment_schedule_id');

        return view('physical-certification-administration.activities.index', [
            'activities' => $activities,
            'filters' => $filters,
            'options' => $scope->options($user),
            'scheduleStatuses' => \App\Enums\ScheduleStatus::options(),
            'documentCounts' => $documentCounts,
            'packageCounts' => $packageCounts,
        ]);
    }

    public function show(Request $request, int $schedule, PhysicalAdminScopeService $scope, PhysicalSourceDataService $source): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($scope->isAllowed($user), 403);
        $activity = $scope->schedule($user, $schedule);

        $tabs = [
            'informasi' => 'Informasi Kegiatan',
            'peserta' => 'Peserta',
            'asesor' => 'Asesor',
            'persiapan' => 'Dokumen Persiapan',
            'kehadiran' => 'Daftar Hadir',
            'berita-acara' => 'Berita Acara',
            'hasil-keputusan' => 'Hasil dan Keputusan',
            'dokumentasi' => 'Dokumentasi',
            'paket-laporan' => 'Paket Laporan',
            'riwayat-dokumen' => 'Riwayat Dokumen',
        ];
        $tab = (string) $request->query('tab', 'informasi');
        if (! array_key_exists($tab, $tabs)) {
            $tab = 'informasi';
        }

        $data = $source->source($activity);
        $documents = $scope->documents($user)
            ->where('assessment_schedule_id', $activity->id)
            ->with(['creator', 'finalizer', 'signatories'])
            ->orderBy('document_type')
            ->get()
            ->keyBy('document_type');
        $packages = $scope->packages($user)
            ->where('assessment_schedule_id', $activity->id)
            ->with('items')
            ->orderByDesc('id')
            ->get();
        $checklist = $scope->checklists($user)
            ->where('assessment_schedule_id', $activity->id)
            ->with('items')
            ->first();
        $printLogs = \App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentPrintLog::query()
            ->where('assessment_schedule_id', $activity->id)
            ->with('printer')
            ->orderByDesc('printed_at')
            ->limit(50)
            ->get();
        $versions = \App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentVersion::query()
            ->whereIn('physical_document_record_id', $documents->pluck('id'))
            ->with(['document', 'creator'])
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->get();

        return view('physical-certification-administration.activities.show', [
            'activity' => $activity,
            'data' => $data,
            'tabs' => $tabs,
            'tab' => $tab,
            'documents' => $documents,
            'documentTypes' => DocumentType::cases(),
            'packages' => $packages,
            'checklist' => $checklist,
            'printLogs' => $printLogs,
            'versions' => $versions,
            'statusOptions' => DocumentStatus::options(),
        ]);
    }
}
