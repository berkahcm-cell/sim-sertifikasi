<?php

namespace App\Modules\PublicPortal\Http\Controllers\Public;

use App\Modules\PublicPortal\Services\PublicPortalService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class SchemeController extends Controller
{
    public function index(Request $request, PublicPortalService $portal): View
    {
        $filters = [
            'search' => mb_substr(trim((string) $request->query('search', $request->query('q', ''))), 0, 120),
            'type' => mb_substr(trim((string) $request->query('type', '')), 0, 40),
        ];

        $types = $portal->schemeTypeOptions();

        if ($filters['type'] !== '' && ! array_key_exists($filters['type'], $types)) {
            $filters['type'] = '';
        }

        return view('public-portal.schemes.index', [
            'identity' => $portal->identity(),
            'schemes' => $portal->paginateSchemes($filters, 9),
            'filters' => $filters,
            'types' => $types,
        ]);
    }

    public function show(int $scheme, PublicPortalService $portal): View
    {
        return view('public-portal.schemes.show', [
            'identity' => $portal->identity(),
            ...$portal->schemeDetail($scheme),
        ]);
    }
}
