<?php

namespace App\Modules\ApplicationSettings\Http\Controllers;

use App\Enums\CertificateNumberResetPolicy;
use App\Models\User;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use App\Modules\Certificates\Services\CertificateSettingService;
use App\Modules\Certification\Models\CertificateTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function __construct(
        private readonly ApplicationSettingsService $settings,
        private readonly CertificateSettingService $certificateSettings,
    ) {}

    public function edit(): View
    {
        Gate::authorize('settings.view');

        return view('application-settings.certificate', [
            'identity' => $this->settings->identity(),
            'setting' => $this->certificateSettings->current(),
            'templates' => CertificateTemplate::query()
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'version', 'is_default']),
            'resetPolicies' => CertificateNumberResetPolicy::options(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('settings.update');

        $data = $request->validate([
            'organization_name' => ['required', 'string', 'max:150'],
            'organization_address' => ['nullable', 'string', 'max:500'],
            'organization_contact' => ['nullable', 'string', 'max:150'],
            'organization_website' => ['nullable', 'string', 'max:255'],
            'default_validity_years' => ['required', 'integer', 'min:1', 'max:50'],
            'verification_notice' => ['nullable', 'string', 'max:1000'],
            'default_template_id' => ['nullable', 'integer', 'exists:certificate_templates,id'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $this->certificateSettings->updateSettings(
            $this->certificateSettings->current(),
            $data,
            $actor,
            $request,
        );

        return redirect()->route('admin.application-settings.certificate.edit')
            ->with('success', 'Pengaturan sertifikat berhasil disimpan.');
    }

    public function updateNumbering(Request $request): RedirectResponse
    {
        Gate::authorize('settings.update');

        $data = $request->validate([
            'organization_code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/'],
            'number_format' => ['required', 'string', 'max:150'],
            'number_sequence_length' => ['required', 'integer', 'min:3', 'max:12'],
            'number_reset_policy' => ['required', Rule::in(CertificateNumberResetPolicy::values())],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $this->certificateSettings->updateNumbering(
            $this->certificateSettings->current(),
            $data,
            $actor,
            $request,
        );

        return redirect()->route('admin.application-settings.certificate.edit')
            ->with('success', 'Penomoran sertifikat berhasil disimpan.');
    }
}
