<?php

namespace App\Modules\PublicPortal\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\PublicPortal\Http\Requests\PortalSettingsRequest;
use App\Modules\PublicPortal\Services\PublicPortalService;
use App\Modules\PublicPortal\Services\PublicPublicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        private readonly PublicPortalService $portal,
        private readonly PublicPublicationService $publications,
    ) {}

    public function edit(Request $request): View
    {
        $this->authorizeSettings($request);

        return view('public-portal.admin.settings.edit', [
            'settings' => $this->portal->settings(),
        ]);
    }

    public function update(PortalSettingsRequest $request): RedirectResponse
    {
        $this->authorizeSettings($request);
        /** @var User $actor */
        $actor = $request->user();

        $this->publications->updateSettings(
            $request->boolean('ongoing_publication'),
            $request->boolean('registration_enabled'),
            $actor,
            $request,
        );

        return redirect()->route('admin.public-portal.settings.edit')
            ->with('success', 'Pengaturan portal publik berhasil diperbarui.');
    }

    private function authorizeSettings(Request $request): void
    {
        abort_unless($request->user()?->can('public_portal.manage-settings'), 403);
    }
}
