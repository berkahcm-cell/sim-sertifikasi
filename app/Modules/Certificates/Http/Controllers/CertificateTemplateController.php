<?php

namespace App\Modules\Certificates\Http\Controllers;

use App\Models\User;
use App\Modules\Certificates\Http\Requests\StoreCertificateTemplateRequest;
use App\Modules\Certificates\Http\Requests\UpdateCertificateTemplateRequest;
use App\Modules\Certificates\Services\CertificateTemplateService;
use App\Modules\Certification\Models\CertificateTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pengelolaan template sertifikat berversi (khusus Superadmin/Admin LSP
 * dengan izin certificates.manage-templates).
 */
class CertificateTemplateController extends Controller
{
    public function __construct(private readonly CertificateTemplateService $templates) {}

    public function index(): View
    {
        Gate::authorize('viewAny', CertificateTemplate::class);

        $templates = CertificateTemplate::query()
            ->withCount('certificates')
            ->orderByDesc('is_default')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('certificates.templates.index', [
            'templates' => $templates,
            'can' => [
                'create' => Gate::allows('create', CertificateTemplate::class),
                'update' => Gate::allows('update', CertificateTemplate::class),
                'activate' => Gate::allows('activate', CertificateTemplate::class),
                'deactivate' => Gate::allows('deactivate', CertificateTemplate::class),
                'setDefault' => Gate::allows('setDefault', CertificateTemplate::class),
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', CertificateTemplate::class);

        return view('certificates.templates.create', [
            'template' => new CertificateTemplate([
                'paper_size' => 'A4',
                'orientation' => 'portrait',
                'label' => (string) config('sim_serti.certificate_pdf_label', 'DRAFT TEMPLATE'),
                'is_active' => true,
                'version' => '1.0',
            ]),
        ]);
    }

    public function store(StoreCertificateTemplateRequest $request): RedirectResponse
    {
        Gate::authorize('create', CertificateTemplate::class);

        $data = $request->validated();
        $data = $this->prepareData($request, $data);

        /** @var User $actor */
        $actor = $request->user();
        $template = $this->templates->create($data, $actor, $request);

        return redirect()
            ->route('certificates.templates.index')
            ->with('success', 'Template sertifikat '.$template->name.' (v'.$template->version.') berhasil dibuat.');
    }

    public function edit(CertificateTemplate $template): View
    {
        Gate::authorize('update', $template);

        return view('certificates.templates.edit', [
            'template' => $template,
        ]);
    }

    public function update(UpdateCertificateTemplateRequest $request, CertificateTemplate $template): RedirectResponse
    {
        Gate::authorize('update', $template);

        $data = $this->prepareData($request, $request->validated());

        /** @var User $actor */
        $actor = $request->user();
        $updated = $this->templates->update($template, $data, $actor, $request);

        return redirect()
            ->route('certificates.templates.index')
            ->with('success', 'Template sertifikat diperbarui (versi '.$updated->version.').');
    }

    public function activate(Request $request, CertificateTemplate $template): RedirectResponse
    {
        Gate::authorize('activate', $template);

        /** @var User $actor */
        $actor = $request->user();
        $this->templates->activate($template, $actor, $request);

        return redirect()
            ->route('certificates.templates.index')
            ->with('success', 'Template sertifikat diaktifkan.');
    }

    public function deactivate(Request $request, CertificateTemplate $template): RedirectResponse
    {
        Gate::authorize('deactivate', $template);

        /** @var User $actor */
        $actor = $request->user();
        $this->templates->deactivate($template, $actor, $request);

        return redirect()
            ->route('certificates.templates.index')
            ->with('success', 'Template sertifikat dinonaktifkan.');
    }

    public function setDefault(Request $request, CertificateTemplate $template): RedirectResponse
    {
        Gate::authorize('setDefault', $template);

        /** @var User $actor */
        $actor = $request->user();
        $this->templates->setDefault($template, $actor, $request);

        return redirect()
            ->route('certificates.templates.index')
            ->with('success', 'Template sertifikat ditetapkan sebagai default.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepareData(Request $request, array $data): array
    {
        unset($data['background']);

        if ($request->hasFile('background')) {
            $path = $request->file('background')->store('certificates/templates', 'local');

            if ($path === false) {
                throw ValidationException::withMessages([
                    'background' => 'Gagal menyimpan berkas latar template.',
                ]);
            }

            $data['background_path'] = $path;
        }

        if (array_key_exists('layout', $data)) {
            $data['layout'] = $this->parseLayout($data['layout']);
        }

        return $data;
    }

    private function parseLayout(mixed $layout): ?array
    {
        if (is_array($layout)) {
            return $layout;
        }

        $text = trim((string) $layout);

        if ($text === '') {
            return null;
        }

        $decoded = json_decode($text, true);

        if (! is_array($decoded)) {
            throw ValidationException::withMessages([
                'layout' => 'Tata letak harus berupa objek JSON yang valid.',
            ]);
        }

        return $decoded;
    }
}
