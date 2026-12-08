<?php

namespace App\Modules\PartnerManagement\Http\Controllers;

use App\Models\User;
use App\Modules\PartnerManagement\Http\Requests\StoreMitraTukRequest;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\PartnerManagement\Services\MitraManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

class MitraTukController extends Controller
{
    public function __construct(
        private readonly MitraManagementService $mitras,
    ) {}

    public function store(StoreMitraTukRequest $request, Mitra $mitra): RedirectResponse
    {
        Gate::authorize('update', $mitra);

        /** @var User $actor */
        $actor = $request->user();

        $tuk = $this->mitras->createTuk($mitra, $request->validated(), $actor, $request);

        return redirect()->route('mitras.show', $mitra)
            ->with('success', "TUK {$tuk->name} berhasil dibuat dan dihubungkan ke mitra.");
    }
}
