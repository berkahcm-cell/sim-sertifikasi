<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
|
| Public landing and health routes stay open. The dashboard is protected by
| Laravel's auth middleware from Sprint 03 onward.
|
*/

Route::get('/', HomeController::class)->name('home');
Route::get('/dashboard', DashboardController::class)
    ->middleware('auth')
    ->name('dashboard');
