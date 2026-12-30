<?php

namespace App\Modules\PhysicalCertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentTemplate;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalAdminScopeService;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalTemplateService;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentType;
use App\Modules\PhysicalCertificationAdministration\Support\TemplateCategory;
use App\Modules\PhysicalCertificationAdministration\Support\TemplateKind;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class TemplateController extends Controller
{
    public function __construct(
        private readonly PhysicalAdminScopeService $scope,
        private readonly PhysicalTemplateService $templates,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('viewAny', PhysicalDocumentTemplate::class);

        $templates = PhysicalDocumentTemplate::query()
            ->with(['creator', 'reviewer'])
            ->when($request->query('category'), fn ($q, $category) => $q->where('category', $category))
            ->when($request->query('kind'), fn ($q, $kind) => $q->where('kind', $kind))
            ->orderBy('category')
            ->orderBy('name')
            ->paginate((int) config('sim_serti.physical_admin.per_page', 20))
            ->withQueryString();

        return view('physical-certification-administration.templates.index', [
            'templates' => $templates,
            'categories' => TemplateCategory::options(),
            'kinds' => TemplateKind::options(),
            'documentTypes' => DocumentType::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('create', PhysicalDocumentTemplate::class);

        $validated = $this->validateTemplate($request, true);
        if ($request->hasFile('file')) {
            $validated['file'] = $request->file('file');
        }
        $this->templates->create($user, $validated, $validated['file'] ?? null, $request);

        return back()->with('status', 'Template dokumen disimpan pada penyimpanan privat.');
    }

    public function update(Request $request, int $template): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $model = PhysicalDocumentTemplate::query()->findOrFail($template);
        Gate::authorize('update', $model);

        $validated = $this->validateTemplate($request, false, $model->id);
        if ($request->hasFile('file')) {
            $validated['file'] = $request->file('file');
        }
        $this->templates->update($model, $user, $validated, $validated['file'] ?? null, $request);

        return back()->with('status', 'Template diperbarui dengan riwayat perubahan.');
    }

    public function review(Request $request, int $template): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $model = PhysicalDocumentTemplate::query()->findOrFail($template);
        Gate::authorize('review', $model);
        $this->templates->review($model, $user, $request);

        return back()->with('status', 'Template internal ditandai telah ditinjau.');
    }

    public function download(Request $request, int $template): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scope->isLspWide($user), 403);
        $model = PhysicalDocumentTemplate::query()->findOrFail($template);
        Gate::authorize('view', $model);

        $disk = (string) config('sim_serti.physical_admin.storage_disk', 'local');
        if (! $model->file_path || ! Storage::disk($disk)->exists($model->file_path)) {
            abort(404, 'Berkas template tidak ditemukan.');
        }

        return Storage::disk($disk)->download($model->file_path, $model->original_name ?: ('template-'.$model->code), [
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }

    /** @return array<string, mixed> */
    private function validateTemplate(Request $request, bool $creating, ?int $ignoreId = null): array
    {
        $disk = (string) config('sim_serti.physical_admin.storage_disk', 'local');
        $fileRule = $creating ? 'nullable' : 'nullable';

        return $request->validate([
            'category' => ['required', Rule::in(TemplateCategory::values())],
            'name' => ['required', 'string', 'max:180'],
            'code' => ['required', 'string', 'max:80', Rule::unique('physical_document_templates', 'code')->ignore($ignoreId)],
            'document_type' => ['nullable', Rule::in(DocumentType::values())],
            'version' => ['required', 'string', 'max:30'],
            'effective_date' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'source_reference' => ['nullable', 'string', 'max:2000'],
            'kind' => ['required', Rule::in(array_keys(TemplateKind::options()))],
            'change_note' => ['nullable', 'string', 'max:500'],
            'file' => [$fileRule, 'file', 'max:'.(int) config('sim_serti.physical_admin.template_max_kb', 5120), 'mimes:'.config('sim_serti.physical_admin.template_mimes', 'pdf,doc,docx,jpg,jpeg,png')],
        ]);
    }
}
