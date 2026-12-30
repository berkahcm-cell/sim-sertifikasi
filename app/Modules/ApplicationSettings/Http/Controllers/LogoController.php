<?php

namespace App\Modules\ApplicationSettings\Http\Controllers;

use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;

/**
 * Menyajikan logo aplikasi dari disk privat agar dapat ditampilkan pada
 * halaman publik maupun dashboard tanpa symlink storage.
 */
class LogoController extends Controller
{
    public function show(ApplicationSettingsService $settings): Response
    {
        $path = $settings->logoPath();

        if ($path === null) {
            abort(404);
        }

        try {
            $disk = Storage::disk(ApplicationSettingsService::LOGO_DISK);
            if (! $disk->exists($path)) {
                abort(404);
            }
            $content = (string) $disk->get($path);
            $mime = $disk->mimeType($path) ?: 'image/png';
        } catch (\Throwable) {
            abort(404);
        }

        return response($content, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
