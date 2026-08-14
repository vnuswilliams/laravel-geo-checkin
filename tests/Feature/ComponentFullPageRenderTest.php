<?php

namespace VnusWilliams\GeoCheckin\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use VnusWilliams\GeoCheckin\Tests\Models\Employee;
use VnusWilliams\GeoCheckin\Tests\TestCase;

/**
 * Rend les composants Livewire dans une vraie page (rendu HTTP complet),
 * pour vérifier qu'ils ne comportent qu'une seule racine DOM. Livewire lève
 * MultipleRootElementsDetectedException dès qu'un composant a plusieurs racines
 * lorsque app.debug est activé, ce qui était le cas dans l'application
 * consommatrice.
 */
class ComponentFullPageRenderTest extends TestCase
{
    /**
     * Rends un composant dans une page complète et renvoie la réponse HTTP.
     */
    private function renderComponentInPage(string $component): TestResponse
    {
        config(['app.debug' => true]);

        $employee = Employee::create([
            'company_id' => (string) Str::uuid(),
            'name' => 'Employé Test',
        ]);

        $this->actingAs($employee);

        $this->app['view']->getFinder()->addLocation(__DIR__.'/../views');

        Route::get('/_test/geo-checkin/component', fn () => view('full-page-layout', [
            'component' => $component,
        ]));

        return $this->get('/_test/geo-checkin/component');
    }

    /**
     * Le gestionnaire de sites de travail se rend dans une page complète.
     */
    #[Test]
    public function the_admin_work_location_manager_renders_in_a_full_page(): void
    {
        $this->renderComponentInPage('geo-checkin::admin-work-location-manager')
            ->assertOk()
            ->assertSee('Nouveau site de travail');
    }

    /**
     * Le rapport RH se rend dans une page complète.
     */
    #[Test]
    public function the_admin_attendance_report_renders_in_a_full_page(): void
    {
        $this->renderComponentInPage('geo-checkin::admin-attendance-report')
            ->assertOk()
            ->assertSee('Employé');
    }

    /**
     * Le widget de pointage se rend dans une page complète.
     */
    #[Test]
    public function the_employee_checkin_widget_renders_in_a_full_page(): void
    {
        $this->renderComponentInPage('geo-checkin::employee-checkin-widget')
            ->assertOk()
            ->assertSee('Pointer');
    }
}
