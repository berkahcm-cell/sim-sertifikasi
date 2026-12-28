<?php

namespace App\Modules\PublicPortal\Http\Controllers\Public;

use App\Modules\PublicPortal\Services\PublicPortalService;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class OngoingController extends Controller
{
    public function __invoke(PublicPortalService $portal): View
    {
        return view('public-portal.ongoing', [
            'identity' => $portal->identity(),
            ...$portal->ongoingData(),
        ]);
    }
}
