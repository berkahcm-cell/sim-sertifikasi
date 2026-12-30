<?php

namespace App\Modules\ApplicationSettings\Http\Controllers;

use App\Models\User;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IdentityController extends Controller
{
    public function __construct(private readonly ApplicationSettingsService $settings) {}

    public function edit(): View
    {
        Gate::authorize('settings.view');

        return view('application-settings.identity', [
            'identity' => $this->settings->identity(),
            'timezones' => ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'],
            'locales' => ['id' => 'Bahasa Indonesia', 'en' => 'English'],
            'currencies' => ['IDR' => 'Rupiah Indonesia (IDR)', 'USD' => 'US Dollar (USD)'],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('settings.update');

        $data = $request->validate([
            'app_name' => ['required', 'string', 'max:100'],
            'lsp_name' => ['required', 'string', 'max:150'],
            'lsp_code' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9._-]+$/'],
            'lsp_address' => ['required', 'string', 'max:500'],
            'lsp_contact' => ['required', 'string', 'max:150'],
            'lsp_email' => ['nullable', 'email', 'max:150'],
            'lsp_website' => ['nullable', 'string', 'max:255'],
            'app_footer_text' => ['required', 'string', 'max:255'],
            'default_timezone' => ['required', Rule::in(['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'])],
            'default_locale' => ['required', Rule::in(['id', 'en'])],
            'default_currency' => ['required', Rule::in(['IDR', 'USD'])],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $this->settings->updateIdentity($data, $actor, $request);

        return redirect()->route('admin.application-settings.identity.edit')
            ->with('success', 'Identitas aplikasi dan LSP berhasil disimpan.');
    }

    public function uploadLogo(Request $request): RedirectResponse
    {
        Gate::authorize('settings.update');

        $file = $request->validate([
            'logo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ])['logo'];

        /** @var User $actor */
        $actor = $request->user();
        $this->settings->storeLogo($file, $actor, $request);

        return redirect()->route('admin.application-settings.identity.edit')
            ->with('success', 'Logo aplikasi berhasil diunggah.');
    }

    public function deleteLogo(Request $request): RedirectResponse
    {
        Gate::authorize('settings.update');

        /** @var User $actor */
        $actor = $request->user();
        $this->settings->deleteLogo($actor, $request);

        return redirect()->route('admin.application-settings.identity.edit')
            ->with('success', 'Logo aplikasi berhasil dihapus.');
    }
}
