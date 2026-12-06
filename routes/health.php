<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Operational health route
|--------------------------------------------------------------------------
|
| This route is intentionally registered outside the "web" middleware group
| so it does not depend on database-backed sessions or CSRF state. It must be
| able to report a database outage instead of failing with an HTTP 500.
|
*/

Route::middleware('api')->group(function (): void {
    Route::get('/health', HealthController::class)->name('health');
});
