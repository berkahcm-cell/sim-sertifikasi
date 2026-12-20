<?php

namespace App\Modules\Certificates\Http\Controllers;

use App\Enums\CertificateNumberResetPolicy;
use App\Models\User;
use App\Modules\Certificates\Http\Requests\UpdateCertificateNumberingRequest;
use App\Modules\Certificates\Http\Requests\UpdateCertificateSettingsRequest;
use App\Modules\Certificates\Services\CertificateSettingService;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificateNumberSequence;
use App\Modules\Certification\Models\CertificateTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pengaturan identitas organisasi, default masa berlaku, template default,
 * serta penomoran sertifikat (khusus Superadmin).
 */
class CertificateSettingController extends Controller
{
    public function __construct(private readonly CertificateSettingService $settings) {}

    public function edit(): View
    {
        Gate::authorize('manageSettings', Certificate::class);

        return view('certificates.settings', [
            'setting' => $this->settings->current(),
            'templates' => CertificateTemplate::query()
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'version', 'is_default', 'label']),
        ]);
    }

    public function update(UpdateCertificateSettingsRequest $request): RedirectResponse
    {
        Gate::authorize('manageSettings', Certificate::class);

        /** @var User $actor */
        $actor = $request->user();
        $this->settings->updateSettings(
            $this->settings->current(),
            $request->validated(),
            $actor,
            $request,
        );

        return redirect()
            ->route('certificates.settings.edit')
            ->with('success', 'Pengaturan sertifikat berhasil disimpan.');
    }

    public function numbering(): View
    {
        Gate::authorize('manageNumbering', Certificate::class);

        return view('certificates.numbering', [
            'setting' => $this->settings->current(),
            'sequences' => CertificateNumberSequence::query()
                ->orderByDesc('last_generated_at')
                ->orderByDesc('id')
                ->limit(50)
                ->get(),
            'resetPolicies' => CertificateNumberResetPolicy::options(),
        ]);
    }

    public function updateNumbering(UpdateCertificateNumberingRequest $request): RedirectResponse
    {
        Gate::authorize('manageNumbering', Certificate::class);

        /** @var User $actor */
        $actor = $request->user();
        $this->settings->updateNumbering(
            $this->settings->current(),
            $request->validated(),
            $actor,
            $request,
        );

        return redirect()
            ->route('certificates.numbering.edit')
            ->with('success', 'Konfigurasi penomoran sertifikat berhasil disimpan.');
    }

    public function resetNumbering(Request $request): RedirectResponse
    {
        Gate::authorize('manageNumbering', Certificate::class);

        /** @var User $actor */
        $actor = $request->user();
        $count = $this->settings->resetNumbering($actor, $request);

        return redirect()
            ->route('certificates.numbering.edit')
            ->with('success', "Urutan penomoran berhasil direset ({$count} kelompok urutan dihapus).");
    }
}
