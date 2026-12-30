<?php

namespace App\Modules\PhysicalCertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalReportPackage;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalAdminScopeService;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalPrintService;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalReportPackageService;
use App\Modules\PhysicalCertificationAdministration\Support\PackageType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class PackageController extends Controller
{
    public function __construct(
        private readonly PhysicalAdminScopeService $scope,
        private readonly PhysicalReportPackageService $packages,
        private readonly PhysicalPrintService $printer,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('viewAny', PhysicalReportPackage::class);
        $filters = $this->scope->filters($user, $request->query());

        $packages = $this->scope->packages($user)
            ->whereHas('schedule', fn (Builder $q) => $this->scope->applyScheduleFilters($q, $filters))
            ->with(['schedule', 'tuk', 'scheme', 'creator', 'items'])
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.physical_admin.per_page', 20))
            ->withQueryString();

        $activities = $this->scope->applyScheduleFilters($this->scope->schedules($user), $filters)
            ->with(['scheme', 'tuk'])
            ->orderByDesc('assessment_date')
            ->limit(100)
            ->get();

        return view('physical-certification-administration.packages.index', [
            'packages' => $packages,
            'activities' => $activities,
            'packageTypes' => PackageType::options(),
            'filters' => $filters,
            'options' => $this->scope->options($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('create', PhysicalReportPackage::class);

        $validated = $request->validate([
            'assessment_schedule_id' => ['required', 'integer', 'min:1'],
            'package_type' => ['required', Rule::in(PackageType::values())],
            'title' => ['nullable', 'string', 'max:200'],
        ]);
        $schedule = $this->scope->schedule($user, (int) $validated['assessment_schedule_id']);
        $package = $this->packages->createDraft($user, $schedule, PackageType::from($validated['package_type']), $validated['title'] ?? null, $request);

        return redirect()->route('admin.physical-admin.packages.show', $package->id)->with('status', 'Draf paket laporan fisik dibuat.');
    }

    public function show(Request $request, int $package): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->scope->package($user, $package);
        Gate::authorize('view', $model);
        $model->load(['items.document', 'schedule', 'tuk', 'scheme', 'creator', 'finalizer']);

        return view('physical-certification-administration.packages.show', [
            'package' => $model,
            'canManage' => $user->can('update', $model),
            'canFinalize' => $user->can('finalize', $model),
        ]);
    }

    public function update(Request $request, int $package): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->scope->package($user, $package);
        Gate::authorize('update', $model);

        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.include' => ['nullable', 'boolean'],
            'items.*.sort_order' => ['nullable', 'integer', 'min:1', 'max:999'],
            'items.*.title' => ['nullable', 'string', 'max:200'],
        ]);

        $this->packages->updateItems($model, $validated['items'], $user, $request);

        return back()->with('status', 'Pilihan dan urutan dokumen paket diperbarui; dokumen belum final otomatis dikecualikan.');
    }

    public function refresh(Request $request, int $package): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->scope->package($user, $package);
        Gate::authorize('update', $model);
        $type = PackageType::tryFrom((string) $model->package_type) ?? PackageType::AdministrasiKegiatan;
        $this->packages->rebuildItems($model, $model->schedule, $type, $request);

        return back()->with('status', 'Daftar dokumen paket disusun ulang dari registri dokumen.');
    }

    public function preview(Request $request, int $package): View|Response
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->scope->package($user, $package);
        Gate::authorize('view', $model);
        $model->load(['items.document', 'schedule', 'tuk', 'scheme']);
        if ($request->query('pdf') === '1') {
            return $this->printer->packagePdf($model->refresh()->load('items'), 'paket-'.$model->id.'.pdf');
        }

        return $this->printer->packagePreview($model);
    }

    public function finalize(Request $request, int $package): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->scope->package($user, $package);
        Gate::authorize('finalize', $model);
        $this->packages->finalize($model, $user, $request);

        return back()->with('status', 'Paket laporan fisik difinalisasi dan PDF gabungan tersimpan di arsip privat.');
    }

    public function archive(Request $request, int $package): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->scope->package($user, $package);
        Gate::authorize('archive', $model);
        $this->packages->archive($model, $user, $request);

        return back()->with('status', 'Paket laporan fisik diarsipkan.');
    }

    public function download(Request $request, int $package): Response
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->scope->package($user, $package);
        Gate::authorize('download', $model);

        if (! $model->file_path || ! Storage::disk((string) config('sim_serti.physical_admin.storage_disk', 'local'))->exists($model->file_path)) {
            abort(404, 'Berkas PDF paket belum tersedia.');
        }

        return Storage::disk((string) config('sim_serti.physical_admin.storage_disk', 'local'))
            ->download($model->file_path, $model->original_name ?: 'paket-laporan-fisik.pdf', [
                'Content-Type' => 'application/pdf',
                'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            ]);
    }
}
