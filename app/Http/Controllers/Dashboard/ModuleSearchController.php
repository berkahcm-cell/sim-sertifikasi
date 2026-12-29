<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Support\Navigation\ModuleRegistry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModuleSearchController extends Controller
{
    public function __invoke(Request $request, ModuleRegistry $registry): View
    {
        $term = trim((string) $request->query('q', ''));
        $term = mb_substr($term, 0, 100);

        return view('dashboard.modules.search', [
            'title' => 'Cari Modul',
            'term' => $term,
            'groups' => $term !== '' ? $registry->search($request->user(), $term) : [],
            'allGroups' => $registry->groupsFor($request->user()),
        ]);
    }
}
