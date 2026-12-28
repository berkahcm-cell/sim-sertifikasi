<?php

namespace App\Modules\PublicPortal\Http\Controllers\Admin;

use App\Modules\PublicPortal\Models\PublicAnnouncement;
use App\Modules\PublicPortal\Models\PublicBanner;
use App\Modules\PublicPortal\Models\PublicFaq;
use App\Modules\PublicPortal\Models\PublicGuide;
use App\Modules\PublicPortal\Models\PublicPublicationHistory;
use App\Modules\PublicPortal\Services\PublicPortalService;
use App\Modules\SchemeManagement\Models\Scheme;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(PublicPortalService $portal): View
    {
        return view('public-portal.admin.dashboard', [
            'stats' => [
                'guides' => PublicGuide::query()->count(),
                'guides_published' => PublicGuide::query()->publiclyVisible()->count(),
                'faqs' => PublicFaq::query()->count(),
                'faqs_published' => PublicFaq::query()->publiclyVisible()->count(),
                'announcements' => PublicAnnouncement::query()->count(),
                'announcements_published' => PublicAnnouncement::query()->publiclyVisible()->count(),
                'banners' => PublicBanner::query()->count(),
                'banners_published' => PublicBanner::query()->publiclyVisible()->count(),
                'schemes_published' => Scheme::query()->published()->count(),
                'schedules_published' => $portal->filteredScheduleQuery([])->count(),
            ],
            'settings' => $portal->settings(),
            'histories' => PublicPublicationHistory::query()->with('actor')->latest('id')->limit(10)->get(),
        ]);
    }
}
