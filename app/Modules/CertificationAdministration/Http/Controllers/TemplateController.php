<?php

namespace App\Modules\CertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\CertificationAdministration\Models\AssessmentAdminNumberSequence;
use App\Modules\CertificationAdministration\Models\AssessmentAdminTemplate;
use App\Modules\CertificationAdministration\Services\DocumentNumberGenerator;
use App\Modules\CertificationAdministration\Services\PrintDocumentService;
use App\Modules\CertificationAdministration\Services\TemplateService;
use App\Modules\CertificationAdministration\Support\DocumentType;
use App\Modules\CertificationAdministration\Support\TemplateType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class TemplateController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'type' => ['nullable', 'string', 'in:'.implode(',', array_keys(TemplateType::options()))],
            'active' => ['nullable', 'string', 'in:0,1'],
        ]);

        $templates = AssessmentAdminTemplate::query()
            ->with(['creator', 'updater'])
            ->withCount('documents')
            ->when($filters['type'] ?? null, fn (Builder $q, $type) => $q->where('document_type', $type))
            ->when(($filters['active'] ?? null) !== null && $filters['active'] !== '', fn (Builder $q) => $q->where('is_active', (bool) $filters['active']))
            ->orderBy('document_type')
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.assessment_admin.per_page', 20))
            ->withQueryString();

        return view('certification-administration.templates.index', [
            'templates' => $templates,
            'filters' => $filters,
            'typeOptions' => TemplateType::options(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', AssessmentAdminTemplate::class);

        return view('certification-administration.templates.create', [
            'template' => new AssessmentAdminTemplate([
                'version' => 1,
                'is_active' => true,
                'paper_size' => 'A4',
                'orientation' => 'portrait',
            ]),
            'typeOptions' => TemplateType::options(),
            'signers' => [],
        ]);
    }

    public function store(Request $request, TemplateService $templates): RedirectResponse
    {
        Gate::authorize('create', AssessmentAdminTemplate::class);

        /** @var User $user */
        $user = $request->user();
        $data = $request->validate($this->rules(false));
        $data['is_active'] = $request->boolean('is_active');
        $template = $templates->create($data, $user, $request);

        return redirect()->route('admin.assessment-admin.templates.edit', $template->getKey())
            ->with('status', 'Template dokumen berhasil dibuat.');
    }

    public function edit(AssessmentAdminTemplate $template): View
    {
        Gate::authorize('update', $template);
        $template->loadCount('documents');

        return view('certification-administration.templates.edit', [
            'template' => $template,
            'typeOptions' => TemplateType::options(),
            'signers' => $template->signer_config ?: [],
        ]);
    }

    public function update(Request $request, TemplateService $templates, AssessmentAdminTemplate $template): RedirectResponse
    {
        Gate::authorize('update', $template);

        /** @var User $user */
        $user = $request->user();
        $data = $request->validate($this->rules(true));
        $data['is_active'] = $request->boolean('is_active');
        $templates->update($template, $data, $user, $request);

        return redirect()->route('admin.assessment-admin.templates.edit', $template->getKey())
            ->with('status', 'Template dokumen berhasil diperbarui.');
    }

    public function logo(Request $request, TemplateService $templates, AssessmentAdminTemplate $template): RedirectResponse
    {
        Gate::authorize('uploadLogo', $template);

        /** @var User $user */
        $user = $request->user();
        $mimes = (string) config('sim_serti.assessment_admin.template_mimes', 'jpg,jpeg,png');
        $maxKb = max(1, (int) config('sim_serti.assessment_admin.template_max_kb', 2048));
        $file = $request->validate([
            'logo' => ['required', 'file', 'image', 'mimes:'.$mimes, 'max:'.$maxKb],
        ])['logo'];

        $templates->uploadLogo($template, $file, $user, $request);

        return redirect()->route('admin.assessment-admin.templates.edit', $template->getKey())
            ->with('status', 'Logo template berhasil diunggah.');
    }

    public function activate(Request $request, TemplateService $templates, AssessmentAdminTemplate $template): RedirectResponse
    {
        Gate::authorize('activate', $template);

        /** @var User $user */
        $user = $request->user();
        $templates->activate($template, $user, $request);

        return redirect()->route('admin.assessment-admin.templates.index')
            ->with('status', 'Template diaktifkan. Template aktif lain untuk jenis yang sama dinonaktifkan.');
    }

    public function deactivate(Request $request, TemplateService $templates, AssessmentAdminTemplate $template): RedirectResponse
    {
        Gate::authorize('deactivate', $template);

        /** @var User $user */
        $user = $request->user();
        $templates->deactivate($template, $user, $request);

        return redirect()->route('admin.assessment-admin.templates.index')
            ->with('status', 'Template dinonaktifkan.');
    }

    public function preview(PrintDocumentService $print, AssessmentAdminTemplate $template): View
    {
        Gate::authorize('view', $template);

        return $print->view([
            'template' => $template,
            'title' => 'PRATINJAU TEMPLATE - '.$template->name,
            'subtitle' => TemplateType::tryFrom((string) $template->document_type)?->label() ?? (string) $template->document_type,
            'blocks' => [
                ['type' => 'kv', 'title' => 'Contoh Blok Identitas', 'rows' => [
                    'Kode Template' => $template->code,
                    'Versi' => (string) $template->version,
                    'Ukuran Kertas' => $template->paper_size.' '.$template->orientationLabel(),
                    'Status' => $template->is_active ? 'Aktif' : 'Tidak Aktif',
                ]],
                ['type' => 'table', 'title' => 'Contoh Blok Tabel', 'headers' => ['No', 'Kolom Contoh', 'Keterangan'], 'rows' => [
                    [1, 'Baris pertama', 'Pratinjau tata letak header, tabel, dan footer.'],
                    [2, 'Baris kedua', 'Data sebenarnya diisi dari modul Sprint 15-19.'],
                ]],
                ['type' => 'text', 'text' => 'Pratinjau ini menampilkan konfigurasi header, kop, logo, footer, dan area penandatangan template. Dokumen final tetap memuat nomor, versi, dan label internal LSP Komsindo.'],
            ],
            'preview' => true,
            'autoPrint' => false,
            'backUrl' => route('admin.assessment-admin.templates.edit', $template->getKey()),
        ]);
    }

    public function numberingEdit(Request $request, DocumentNumberGenerator $numbers): View
    {
        Gate::authorize('viewAny', AssessmentAdminTemplate::class);
        $year = (int) now('Asia/Jakarta')->format('Y');
        $period = (string) $request->query('period', (string) $year);

        if (! preg_match('/^\d{4}$/', $period)) {
            $period = (string) $year;
        }

        $defaults = $numbers->defaults();
        $sequences = AssessmentAdminNumberSequence::query()
            ->where('period', $period)
            ->get()
            ->keyBy('document_type');

        $rows = [];
        foreach (DocumentType::cases() as $type) {
            $sequence = $sequences->get($type->value);
            $rows[] = [
                'type' => $type,
                'label' => $type->label(),
                'prefix' => $sequence?->prefix ?? ($defaults[$type->value]['prefix'] ?? $type->defaultPrefix()),
                'format' => $sequence?->format ?? ($defaults[$type->value]['format'] ?? $type->defaultFormat()),
                'sequence' => $sequence?->sequence ?? 0,
                'sequence_length' => $sequence?->sequence_length ?? ($defaults[$type->value]['sequence_length'] ?? max(1, (int) config('sim_serti.assessment_admin.numbering.sequence_length', 5))),
                'organization_code' => $sequence?->organization_code ?? ($defaults[$type->value]['organization_code'] ?? (string) config('sim_serti.assessment_admin.numbering.organization_code', 'KOM')),
                'existing' => $sequence !== null,
            ];
        }

        return view('certification-administration.templates.numbering', [
            'period' => $period,
            'rows' => $rows,
            'years' => [$year - 1, $year, $year + 1],
        ]);
    }

    public function numberingUpdate(Request $request, DocumentNumberGenerator $numbers): RedirectResponse
    {
        Gate::authorize('viewAny', AssessmentAdminTemplate::class);

        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'document_type' => ['required', 'string', 'in:'.implode(',', DocumentType::values())],
            'period' => ['required', 'string', 'regex:/^\d{4}$/'],
            'prefix' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9_\-\/\.]+$/'],
            'format' => ['required', 'string', 'max:100'],
            'sequence' => ['required', 'integer', 'min:0', 'max:999999'],
            'sequence_length' => ['required', 'integer', 'min:1', 'max:10'],
            'organization_code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9_\-]+$/'],
        ]);

        $numbers->configure(
            (string) $data['document_type'],
            (string) $data['period'],
            [
                'prefix' => strtoupper((string) $data['prefix']),
                'format' => (string) $data['format'],
                'sequence' => (int) $data['sequence'],
                'sequence_length' => (int) $data['sequence_length'],
                'organization_code' => strtoupper((string) $data['organization_code']),
            ],
            $user,
            $request,
        );

        return redirect()->route('admin.assessment-admin.numbering.edit', ['period' => $data['period']])
            ->with('status', 'Konfigurasi penomoran dokumen berhasil disimpan.');
    }

    /** @return array<string, mixed> */
    private function rules(bool $updating): array
    {
        return [
            'code' => [$updating ? 'sometimes' : 'required', 'string', 'max:30', 'regex:/^[A-Za-z0-9][A-Za-z0-9_\-]{1,29}$/'],
            'name' => ['required', 'string', 'max:150'],
            'document_type' => ['required', 'string', 'in:'.implode(',', array_keys(TemplateType::options()))],
            'version' => ['nullable', 'integer', 'min:1', 'max:999'],
            'orientation' => ['required', 'string', 'in:portrait,landscape'],
            'is_active' => ['nullable', 'boolean'],
            'header_title' => ['nullable', 'string', 'max:200'],
            'header_subtitle' => ['nullable', 'string', 'max:300'],
            'kop_text' => ['nullable', 'string', 'max:1000'],
            'header_html' => ['nullable', 'string', 'max:4000'],
            'footer_text' => ['nullable', 'string', 'max:1000'],
            'signer_config' => ['nullable', 'array', 'max:4'],
            'signer_config.*.label' => ['nullable', 'string', 'max:120'],
            'signer_config.*.name' => ['nullable', 'string', 'max:150'],
            'signer_config.*.title' => ['nullable', 'string', 'max:150'],
        ];
    }
}
