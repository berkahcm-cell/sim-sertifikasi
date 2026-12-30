<?php

namespace App\Modules\ApplicationSettings\Http\Controllers;

use App\Models\User;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use App\Modules\CertificationAdministration\Models\AssessmentAdminTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AssessmentTemplateController extends Controller
{
    public function __construct(private readonly ApplicationSettingsService $settings) {}

    public function edit(): View
    {
        Gate::authorize('settings.view');

        return view('application-settings.assessment', [
            'identity' => $this->settings->identity(),
            'assessment' => $this->settings->assessment(),
            'numbering' => $this->settings->numbering(),
            'templates' => AssessmentAdminTemplate::query()
                ->orderBy('document_type')
                ->orderByDesc('version')
                ->get(['id', 'code', 'name', 'document_type', 'version', 'is_active', 'updated_at']),
            'canManageTemplates' => Gate::allows('assessment-admin.templates.manage'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('settings.update');

        $data = $request->validate([
            'internal_label' => ['required', 'string', 'max:150'],
            'draft_label' => ['required', 'string', 'max:30'],
            'license_number' => ['nullable', 'string', 'max:100'],
            'footer_text' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $this->settings->updateAssessment($data, $actor, $request);

        return redirect()->route('admin.application-settings.assessment.edit')
            ->with('success', 'Pengaturan template administrasi asesmen berhasil disimpan.');
    }
}
