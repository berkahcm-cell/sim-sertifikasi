<?php

namespace App\Modules\ApplicationSettings\Http\Middleware;

use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menerapkan pengaturan aplikasi ke config runtime sebelum request web
 * dirender. Kegagalan database (mis. sebelum migrasi) tidak boleh memutus
 * aplikasi; nilai config lama tetap dipakai.
 */
class ApplyApplicationSettings
{
    public function __construct(private readonly ApplicationSettingsService $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $this->settings->applyRuntimeConfiguration();
        } catch (\Throwable) {
            // Fallback ke config bawaan.
        }

        return $next($request);
    }
}
