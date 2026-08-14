<?php

namespace VnusWilliams\GeoCheckin\Tests\Feature;

use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use VnusWilliams\GeoCheckin\Models\WorkLocation;
use VnusWilliams\GeoCheckin\Tests\Models\Employee;
use VnusWilliams\GeoCheckin\Tests\TestCase;

/**
 * Tests du composant admin de gestion des sites de travail.
 */
class AdminWorkLocationManagerTest extends TestCase
{
    /**
     * Crée un employé de test.
     */
    private function createEmployee(): Employee
    {
        return Employee::create([
            'company_id' => (string) Str::uuid(),
            'name' => 'RH Test',
        ]);
    }

    /**
     * Le formulaire permet de créer un site de travail.
     */
    #[Test]
    public function the_form_creates_a_work_location(): void
    {
        $employee = $this->createEmployee();

        $this->actingAs($employee);

        Livewire::test('geo-checkin::admin-work-location-manager')
            ->set('name', 'Agence Yaoundé')
            ->set('latitude', 3.8480)
            ->set('longitude', 11.5021)
            ->set('radiusMeters', 200)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('work_locations', [
            'company_id' => $employee->company_id,
            'name' => 'Agence Yaoundé',
            'latitude' => 3.8480,
            'longitude' => 11.5021,
            'radius_meters' => 200,
            'is_active' => 1,
        ]);
    }

    /**
     * Le formulaire permet de modifier un site existant.
     */
    #[Test]
    public function the_form_updates_an_existing_work_location(): void
    {
        $employee = $this->createEmployee();
        $location = WorkLocation::create([
            'company_id' => $employee->company_id,
            'name' => 'Siège Douala',
            'latitude' => 4.0511,
            'longitude' => 9.7679,
            'radius_meters' => 500,
            'is_active' => true,
        ]);

        $this->actingAs($employee);

        Livewire::test('geo-checkin::admin-work-location-manager')
            ->call('edit', $location->getKey())
            ->set('name', 'Siège Douala (nouveau)')
            ->set('radiusMeters', 1000)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('work_locations', [
            'id' => $location->getKey(),
            'name' => 'Siège Douala (nouveau)',
            'radius_meters' => 1000,
        ]);
    }

    /**
     * La validation rejette un rayon nul ou négatif.
     */
    #[Test]
    public function the_validation_rejects_a_zero_radius(): void
    {
        $employee = $this->createEmployee();

        $this->actingAs($employee);

        Livewire::test('geo-checkin::admin-work-location-manager')
            ->set('name', 'Site invalide')
            ->set('latitude', 4.0511)
            ->set('longitude', 9.7679)
            ->set('radiusMeters', 0)
            ->call('save')
            ->assertHasErrors(['radiusMeters']);

        $this->assertDatabaseMissing('work_locations', ['name' => 'Site invalide']);
    }

    /**
     * On peut désactiver puis réactiver un site.
     */
    #[Test]
    public function a_location_can_be_toggled_active_or_inactive(): void
    {
        $employee = $this->createEmployee();
        $location = WorkLocation::create([
            'company_id' => $employee->company_id,
            'name' => 'Siège Douala',
            'latitude' => 4.0511,
            'longitude' => 9.7679,
            'radius_meters' => 500,
            'is_active' => true,
        ]);

        $this->actingAs($employee);

        Livewire::test('geo-checkin::admin-work-location-manager')
            ->call('toggleActive', $location->getKey());

        $this->assertDatabaseHas('work_locations', [
            'id' => $location->getKey(),
            'is_active' => 0,
        ]);

        Livewire::test('geo-checkin::admin-work-location-manager')
            ->call('toggleActive', $location->getKey());

        $this->assertDatabaseHas('work_locations', [
            'id' => $location->getKey(),
            'is_active' => 1,
        ]);
    }
}
