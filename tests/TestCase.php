<?php

namespace VnusWilliams\GeoCheckin\Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Flux\FluxServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use VnusWilliams\GeoCheckin\GeoCheckinServiceProvider;
use VnusWilliams\GeoCheckin\Tests\Models\Employee;

/**
 * Base de test du package : application Laravel factice avec base SQLite
 * en mémoire et modèle employé de test.
 */
abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    /**
     * Enregistre le ServiceProvider du package ainsi que celui de Livewire
     * pour l'application de test.
     *
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            FluxServiceProvider::class,
            GeoCheckinServiceProvider::class,
        ];
    }

    /**
     * Configure l'environnement de test.
     *
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        $app['config']->set('geo-checkin.models.employee', Employee::class);
    }

    /**
     * Enregistre les migrations du package puis celles spécifiques aux tests
     * (table des employés).
     */
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/migrations');
    }
}
