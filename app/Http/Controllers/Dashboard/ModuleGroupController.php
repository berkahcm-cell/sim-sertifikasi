<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Support\Navigation\ModuleRegistry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModuleGroupController extends Controller
{
    public function __invoke(Request $request, string $group, ModuleRegistry $registry): View
    {
        if (! $registry->isKnownGroup($group)) {
            abort(404);
        }

        $groupData = $registry->groupPageFor($request->user(), $group);

        if ($groupData === null) {
            abort(403, 'Anda tidak memiliki akses ke modul pada kelompok ini.');
        }

        return view('dashboard.modules.group', [
            'title' => $groupData['label'],
            'group' => $groupData,
        ]);
    }
}
