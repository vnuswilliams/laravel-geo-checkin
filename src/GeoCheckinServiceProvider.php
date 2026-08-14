<?php

namespace VnusWilliams\GeoCheckin;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use VnusWilliams\GeoCheckin\Services\CheckinService;
use VnusWilliams\GeoCheckin\Services\GeoDistanceService;

/**
 * ServiceProvider du package laravel-geo-checkin.
 *
 * Charge les migrations, publie la configuration et enregistre les composants
 * Livewire sous le namespace `geo-checkin`.
 */
class GeoCheckinServiceProvider extends ServiceProvider
{
    /**
     * Enregistre les services du package dans le conteneur.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/geo-checkin.php', 'geo-checkin');

        $this->app->singleton(GeoDistanceService::class);
        $this->app->singleton(CheckinService::class);
    }

    /**
     * Démarre les services du package.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->registerAssetRoutes();

        $this->publishes([
            __DIR__.'/../config/geo-checkin.php' => config_path('geo-checkin.php'),
        ], 'geo-checkin-config');

        if (class_exists(Livewire::class)) {
            Livewire::addNamespace(
                namespace: 'geo-checkin',
                viewPath: __DIR__.'/../resources/views/livewire',
            );
        }
    }

    /**
     * Sert localement les assets compilés (Leaflet) du package pour éviter
     * tout import distant (CDN) dans les vues.
     */
    protected function registerAssetRoutes(): void
    {
        Route::get('/geo-checkin/assets/checkin.js', fn (): Response => $this->serveAsset('checkin.js', 'text/javascript'));
        Route::get('/geo-checkin/assets/checkin.css', fn (): Response => $this->serveAsset('checkin.css', 'text/css'));
    }

    /**
     * Renvoie un asset compilé avec cache navigateur optimisé.
     */
    protected function serveAsset(string $file, string $contentType): Response
    {
        $path = __DIR__.'/../resources/dist/'.$file;

        $lastModified = filemtime($path);

        $headers = [
            'Content-Type' => $contentType,
            'Cache-Control' => 'public, max-age=31536000',
            'Last-Modified' => gmdate('D, d M Y H:i:s', $lastModified).' GMT',
            'Expires' => gmdate('D, d M Y H:i:s', strtotime('+1 year')).' GMT',
        ];

        if (($ifModifiedSince = request()->header('if-modified-since')) !== null
            && @strtotime($ifModifiedSince) === $lastModified) {
            return response('', 304, $headers);
        }

        return response()->file($path, $headers);
    }
}
