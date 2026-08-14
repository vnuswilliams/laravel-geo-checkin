<?php

namespace VnusWilliams\GeoCheckin\Tests\Feature;

use Carbon\Carbon;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use VnusWilliams\GeoCheckin\Enums\AttendanceType;
use VnusWilliams\GeoCheckin\Services\CheckinService;
use VnusWilliams\GeoCheckin\Tests\Models\Employee;
use VnusWilliams\GeoCheckin\Tests\TestCase;

/**
 * Tests du tableau de bord admin de consultation des présences.
 */
class AdminAttendanceReportTest extends TestCase
{
    /**
     * Réinitialise l'horloge de test après chaque test.
     */
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Crée un employé de test.
     */
    private function createEmployee(string $name): Employee
    {
        return Employee::create([
            'company_id' => (string) Str::uuid(),
            'name' => $name,
        ]);
    }

    /**
     * Enregistre un pointage d'arrivée valide pour l'employé.
     */
    private function checkIn(Employee $employee): void
    {
        app(CheckinService::class)->register(
            $employee,
            4.0511,
            9.7679,
            accuracyMeters: 20,
            type: AttendanceType::CheckIn,
        );
    }

    /**
     * Le tableau de bord affiche les présences enregistrées.
     */
    #[Test]
    public function the_report_lists_the_recorded_attendances(): void
    {
        $employee = $this->createEmployee('Jean Dupont');
        $this->checkIn($employee);

        Livewire::test('geo-checkin::admin-attendance-report')
            ->assertSee('Jean Dupont');
    }

    /**
     * Le tableau de bord peut être filtré par employé.
     */
    #[Test]
    public function the_report_can_be_filtered_by_employee(): void
    {
        $jean = $this->createEmployee('Jean Dupont');
        $marie = $this->createEmployee('Marie Curie');

        $this->checkIn($jean);
        $this->checkIn($marie);

        $component = Livewire::test('geo-checkin::admin-attendance-report')
            ->set('employeeId', $jean->getKey());

        $this->assertSame(1, $component->get('days')->count());
        $this->assertSame($jean->getKey(), $component->get('days')->first()->employee_id);
    }

    /**
     * Le tableau de bord peut être filtré par période.
     */
    #[Test]
    public function the_report_can_be_filtered_by_period(): void
    {
        $employee = $this->createEmployee('Jean Dupont');
        $this->checkIn($employee);

        $component = Livewire::test('geo-checkin::admin-attendance-report')
            ->set('dateFrom', '2020-01-01')
            ->set('dateTo', '2020-01-31');

        $this->assertSame(0, $component->get('days')->count());
    }

    /**
     * Le tableau de bord exporte les présences filtrées en CSV.
     */
    #[Test]
    public function the_report_exports_the_attendances_as_csv(): void
    {
        Carbon::setTestNow('2026-08-12 10:30:00');

        $employee = $this->createEmployee('Jean Dupont');
        $this->checkIn($employee);

        Livewire::test('geo-checkin::admin-attendance-report')
            ->call('exportCsv')
            ->assertFileDownloaded('attendances-2026-08-12-103000.csv');
    }

    /**
     * Le tableau de bord est restreint aux employés de l'entreprise courante.
     */
    #[Test]
    public function the_report_is_scoped_to_the_authenticated_company(): void
    {
        $rh = $this->createEmployee('RH Gestion');
        $jean = Employee::create([
            'company_id' => $rh->company_id,
            'name' => 'Jean Dupont',
        ]);
        $marie = $this->createEmployee('Marie Curie');

        $this->checkIn($jean);
        $this->checkIn($marie);

        $this->actingAs($rh);

        $component = Livewire::test('geo-checkin::admin-attendance-report');

        $this->assertSame(1, $component->get('days')->count());
        $this->assertSame($jean->getKey(), $component->get('days')->first()->employee_id);
    }

    /**
     * Le bouton de réinitialisation remet tous les filtres à zéro.
     */
    #[Test]
    public function the_reset_action_clears_all_filters(): void
    {
        $employee = $this->createEmployee('Jean Dupont');
        $this->checkIn($employee);

        Livewire::test('geo-checkin::admin-attendance-report')
            ->set('employeeId', $employee->getKey())
            ->set('status', 'out_of_range')
            ->call('resetFilters')
            ->assertSet('employeeId', null)
            ->assertSet('dateFrom', null)
            ->assertSet('dateTo', null)
            ->assertSet('status', null);
    }
}
