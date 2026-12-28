<?php

namespace App\Modules\PublicPortal\Http\Controllers\Public;

use App\Modules\PublicPortal\Services\PublicPortalService;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(PublicPortalService $portal): View
    {
        return view('public-portal.announcements.index', [
            'identity' => $portal->identity(),
            'announcements' => $portal->announcements(),
        ]);
    }

    public function show(string $slug, PublicPortalService $portal): View
    {
        return view('public-portal.announcements.show', [
            'identity' => $portal->identity(),
            'announcement' => $portal->announcementDetail($slug),
        ]);
    }
}
