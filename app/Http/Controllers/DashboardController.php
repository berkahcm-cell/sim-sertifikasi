<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the Sprint 01 dashboard foundation.
     */
    public function __invoke(): View
    {
        return view('dashboard', [
            'modules' => config('sim_serti.modules'),
        ]);
    }
}
