<?php

namespace App\Modules\SchemeManagement\Http\Controllers;

use App\Models\User;
use App\Modules\SchemeManagement\Http\Requests\StoreSchemeVersionRequest;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Services\SchemeManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

class SchemeVersionController extends Controller
{
    public function __construct(
        private readonly SchemeManagementService $schemes,
    ) {}

    public function store(StoreSchemeVersionRequest $request, Scheme $scheme): RedirectResponse
    {
        Gate::authorize('manageVersions', $scheme);

        /** @var User $actor */
        $actor = $request->user();

        $version = $this->schemes->createVersion($scheme, $request->validated(), $actor, $request);

        return redirect()->route('schemes.show', $scheme)
            ->with('success', "Versi {$version->version} berhasil dibuat. Status skema memerlukan verifikasi ulang.");
    }
}
