<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    /**
     * Report application and database health without exposing credentials.
     */
    public function __invoke(): JsonResponse
    {
        $database = [
            'status' => 'ok',
        ];

        $startedAt = microtime(true);

        try {
            DB::select('select 1');
            $database['latency_ms'] = round((microtime(true) - $startedAt) * 1000, 2);
        } catch (Throwable $exception) {
            report($exception);
            $database['status'] = 'error';
        }

        $healthy = $database['status'] === 'ok';

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'application' => config('app.name'),
            'version' => config('sim_serti.version'),
            'environment' => app()->environment(),
            'timestamp' => now()->toIso8601String(),
            'checks' => [
                'database' => $database,
            ],
        ], $healthy ? 200 : 503, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
