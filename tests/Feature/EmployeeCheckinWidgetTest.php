<?php

namespace VnusWilliams\GeoCheckin\Tests\Feature;

use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use VnusWilliams\GeoCheckin\Models\WorkLocation;
use VnusWilliams\GeoCheckin\Tests\Models\Employee;
use VnusWilliams\GeoCheckin\Tests\TestCase;

/**
 * Tests du widget Livewire de pointage côté employé.
 */
class EmployeeCheckinWidgetTest extends TestCase
{
    /**
     * Crée un employé de test.
     */
    private function createEmployee(): Employee
    {
        return Employee::create([
            'company_id' => (string) Str::uuid(),
            'name' => 'Jean Dupont',
        ]);
    }

    /**
     * Un clic sur "Pointer" (check-in) enregistre un pointage valide.
     */
    #[Test]
    public function the_check_in_action_records_a_valid_attendance(): void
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

        Livewire::test('geo-checkin::employee-checkin-widget')
            ->call('checkin', (float) $location->latitude, (float) $location->longitude, 20.0)
            ->assertSet('status', 'valid')
            ->assertSet('message', 'Valide');

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->getKey(),
            'type' => 'check_in',
            'status' => 'valid',
        ]);
    }

    /**
     * Un clic sur "Dépointer" (check-out) enregistre un départ.
     */
    #[Test]
    public function the_check_out_action_records_a_departure(): void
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

        Livewire::test('geo-checkin::employee-checkin-widget')
            ->call('checkout', (float) $location->latitude, (float) $location->longitude, 20.0)
            ->assertSet('status', 'valid');

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->getKey(),
            'type' => 'check_out',
            'status' => 'valid',
        ]);
    }

    /**
     * Sans site configuré, le widget renvoie le statut no_location_defined.
     */
    #[Test]
    public function without_a_location_the_widget_reports_no_location_defined(): void
    {
        $employee = $this->createEmployee();

        $this->actingAs($employee);

        Livewire::test('geo-checkin::employee-checkin-widget')
            ->call('checkin', 4.0511, 9.7679, 20.0)
            ->assertSet('status', 'no_location_defined');
    }
}
