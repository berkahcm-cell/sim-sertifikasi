<?php

namespace App\Modules\PublicPortal\Http\Controllers\Public;

use App\Modules\PublicPortal\Services\PublicPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, PublicPortalService $portal): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        return view('public-portal.home', $portal->homeData());
    }
}
