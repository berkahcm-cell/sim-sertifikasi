<?php

namespace App\Modules\PublicPortal\Http\Controllers\Public;

use App\Modules\PublicPortal\Models\PublicFaq;
use App\Modules\PublicPortal\Models\PublicGuide;
use App\Modules\PublicPortal\Services\PublicPortalService;
use App\Modules\SchemeManagement\Models\Scheme;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __invoke(PublicPortalService $portal): View
    {
        return view('public-portal.profile', [
            'identity' => $portal->identity(),
            'stats' => [
                'active_schemes' => Scheme::query()->published()->count(),
                'public_schedules' => $portal->filteredScheduleQuery([])->count(),
                'guides' => PublicGuide::query()->publiclyVisible()->count(),
                'faqs' => PublicFaq::query()->publiclyVisible()->count(),
            ],
        ]);
    }
}
