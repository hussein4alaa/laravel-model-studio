<?php

namespace G4T\ModelStudio;

use G4T\ModelStudio\Http\Middleware\EnsureEnabled;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ModelStudioServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/model-studio.php', 'model-studio');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'model-studio');

        $this->publishes([
            __DIR__ . '/../config/model-studio.php' => config_path('model-studio.php'),
        ], 'model-studio-config');

        Route::group([
            'prefix' => config('model-studio.path', 'model-studio'),
            'middleware' => array_merge(config('model-studio.middleware', ['web']), [EnsureEnabled::class]),
        ], function () {
            $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        });
    }
}
