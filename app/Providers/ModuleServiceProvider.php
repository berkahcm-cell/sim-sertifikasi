<?php

namespace App\Providers;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the modular monolith conventions.
     *
     * Modules are self-contained directories under app/Modules. Optional
     * routes/web.php, routes/api.php and Database/Migrations directories are
     * discovered automatically so future sprints can stay decoupled.
     */
    public function boot(Filesystem $files): void
    {
        $modulesPath = app_path('Modules');

        if (! $files->isDirectory($modulesPath)) {
            return;
        }

        foreach ($files->directories($modulesPath) as $modulePath) {
            $this->registerRoutes($files, $modulePath);
            $this->registerMigrations($files, $modulePath);
        }
    }

    private function registerRoutes(Filesystem $files, string $modulePath): void
    {
        $webRoutes = $modulePath.DIRECTORY_SEPARATOR.'routes'.DIRECTORY_SEPARATOR.'web.php';
        $apiRoutes = $modulePath.DIRECTORY_SEPARATOR.'routes'.DIRECTORY_SEPARATOR.'api.php';

        if ($files->exists($webRoutes)) {
            Route::middleware('web')->group($webRoutes);
        }

        if ($files->exists($apiRoutes)) {
            Route::middleware('api')->prefix('api')->group($apiRoutes);
        }
    }

    private function registerMigrations(Filesystem $files, string $modulePath): void
    {
        $migrationsPath = $modulePath.DIRECTORY_SEPARATOR.'Database'.DIRECTORY_SEPARATOR.'Migrations';

        if ($files->isDirectory($migrationsPath)) {
            $this->loadMigrationsFrom($migrationsPath);
        }
    }
}
