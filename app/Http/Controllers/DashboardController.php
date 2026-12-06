<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the authenticated dashboard foundation.
     */
    public function __invoke(): View
    {
        return view('dashboard', [
            'user' => request()->user(),
            'modules' => config('sim_serti.modules'),
        ]);
    }
}
