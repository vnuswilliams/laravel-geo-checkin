<?php

namespace VnusWilliams\GeoCheckin\Tests\Feature;

use Carbon\Carbon;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use VnusWilliams\GeoCheckin\Enums\AttendanceStatus;
use VnusWilliams\GeoCheckin\Enums\AttendanceType;
use VnusWilliams\GeoCheckin\Models\AttendanceDay;
use VnusWilliams\GeoCheckin\Models\WorkLocation;
use VnusWilliams\GeoCheckin\Services\CheckinService;
use VnusWilliams\GeoCheckin\Tests\Models\Employee;
use VnusWilliams\GeoCheckin\Tests\TestCase;

/**
 * Tests du service central d'enregistrement des pointages.
 */
class CheckinServiceTest extends TestCase
{
    /**
     * Service central testé.
     */
    private CheckinService $service;

    /**
     * Prépare le service avant chaque test.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(CheckinService::class);
    }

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
    private function createEmployee(array $overrides = []): Employee
    {
        return Employee::create([
            'company_id' => (string) Str::uuid(),
            'name' => 'Jean Dupont',
            ...$overrides,
        ]);
    }

    /**
     * Crée un site de travail de test.
     */
    private function createWorkLocation(string $companyId, array $overrides = []): WorkLocation
    {
        return WorkLocation::create([
            'company_id' => $companyId,
            'name' => 'Siège Douala',
            'latitude' => 4.0511,
            'longitude' => 9.7679,
            'radius_meters' => 500,
            'is_active' => true,
            ...$overrides,
        ]);
    }

    /**
     * Un pointage à l'intérieur du rayon est valide.
     */
    #[Test]
    public function a_check_in_within_the_radius_is_valid(): void
    {
        $employee = $this->createEmployee();
        $location = $this->createWorkLocation($employee->company_id);

        $attendance = $this->service->register(
            $employee,
            (float) $location->latitude,
            (float) $location->longitude,
            accuracyMeters: 20,
            type: AttendanceType::CheckIn,
        );

        $this->assertSame(AttendanceStatus::Valid, $attendance->status);
        $this->assertSame($location->getKey(), $attendance->work_location_id);
        $this->assertLessThanOrEqual(1, $attendance->distance_meters);

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->getKey(),
            'type' => 'check_in',
            'status' => 'valid',
        ]);

        $day = AttendanceDay::query()
            ->where('employee_id', $employee->getKey())
            ->whereDate('date', now()->toDateString())
            ->first();

        $this->assertNotNull($day);
        $this->assertSame('2026-08-12', $day->date->toDateString());
        $this->assertSame('valid', $day->check_in_status->value);
    }

    /**
     * Un pointage hors du rayon est marqué comme hors zone.
     */
    #[Test]
    public function a_check_in_outside_the_radius_is_marked_out_of_range(): void
    {
        $employee = $this->createEmployee();
        $location = $this->createWorkLocation($employee->company_id, [
            'radius_meters' => 100,
        ]);

        $attendance = $this->service->register(
            $employee,
            (float) $location->latitude + 1.0,
            (float) $location->longitude + 1.0,
            accuracyMeters: 20,
            type: AttendanceType::CheckIn,
        );

        $this->assertSame(AttendanceStatus::OutOfRange, $attendance->status);
        $this->assertNotNull($attendance->distance_meters);
        $this->assertGreaterThan(100, $attendance->distance_meters);
    }

    /**
     * Sans site de travail défini, le pointage est marqué no_location_defined.
     */
    #[Test]
    public function without_any_location_the_pointage_is_no_location_defined(): void
    {
        $employee = $this->createEmployee();

        $attendance = $this->service->register(
            $employee,
            4.0511,
            9.7679,
            accuracyMeters: 20,
            type: AttendanceType::CheckIn,
        );

        $this->assertSame(AttendanceStatus::NoLocationDefined, $attendance->status);
        $this->assertNull($attendance->work_location_id);
        $this->assertNull($attendance->distance_meters);

        $day = AttendanceDay::query()
            ->where('employee_id', $employee->getKey())
            ->whereDate('date', now()->toDateString())
            ->first();

        $this->assertNotNull($day);
        $this->assertSame('no_location_defined', $day->check_in_status->value);
    }

    /**
     * Une précision GPS trop faible place le pointage en attente (pending).
     */
    #[Test]
    public function a_low_gps_accuracy_marks_the_pointage_as_pending(): void
    {
        $employee = $this->createEmployee();
        $this->createWorkLocation($employee->company_id);

        $attendance = $this->service->register(
            $employee,
            4.0511,
            9.7679,
            accuracyMeters: 500,
            type: AttendanceType::CheckIn,
        );

        $this->assertSame(AttendanceStatus::Pending, $attendance->status);
    }

    /**
     * Un départ calcule la durée travaillée dans la synthèse journalière.
     */
    #[Test]
    public function a_check_out_computes_the_worked_minutes(): void
    {
        Carbon::setTestNow('2026-08-12 08:00:00');

        $employee = $this->createEmployee();
        $location = $this->createWorkLocation($employee->company_id);

        $this->service->register(
            $employee,
            (float) $location->latitude,
            (float) $location->longitude,
            type: AttendanceType::CheckIn,
        );

        Carbon::setTestNow('2026-08-12 17:30:00');

        $attendance = $this->service->register(
            $employee,
            (float) $location->latitude,
            (float) $location->longitude,
            type: AttendanceType::CheckOut,
        );

        $this->assertSame(AttendanceStatus::Valid, $attendance->status);

        $day = AttendanceDay::where('employee_id', $employee->getKey())->first();

        $this->assertNotNull($day);
        $this->assertSame('2026-08-12 08:00:00', $day->check_in_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-08-12 17:30:00', $day->check_out_at->format('Y-m-d H:i:s'));
        $this->assertSame(570, $day->worked_minutes);
        $this->assertSame('valid', $day->check_out_status->value);
    }

    /**
     * Un seul enregistrement de synthèse existe par employé et par jour,
     * et l'heure d'arrivée conservée est la première.
     */
    #[Test]
    public function multiple_check_ins_keep_a_single_day_summary_with_first_arrival(): void
    {
        Carbon::setTestNow('2026-08-12 08:00:00');

        $employee = $this->createEmployee();
        $location = $this->createWorkLocation($employee->company_id);

        $this->service->register(
            $employee,
            (float) $location->latitude,
            (float) $location->longitude,
            type: AttendanceType::CheckIn,
        );

        Carbon::setTestNow('2026-08-12 09:00:00');

        $this->service->register(
            $employee,
            (float) $location->latitude,
            (float) $location->longitude,
            type: AttendanceType::CheckIn,
        );

        $days = AttendanceDay::where('employee_id', $employee->getKey())->get();

        $this->assertCount(1, $days);
        $this->assertSame('2026-08-12 08:00:00', $days->first()->check_in_at->format('Y-m-d H:i:s'));
    }

    /**
     * Le site assigné à l'employé est prioritaire sur les autres sites actifs.
     */
    #[Test]
    public function the_employee_assigned_location_is_used_first(): void
    {
        $employee = $this->createEmployee();
        $assigned = $this->createWorkLocation($employee->company_id, [
            'name' => 'Site assigné',
        ]);
        $other = $this->createWorkLocation($employee->company_id, [
            'name' => 'Autre site',
            'latitude' => 4.0000,
            'longitude' => 9.0000,
        ]);

        $employee->update(['work_location_id' => $assigned->getKey()]);

        // L'employé se trouve près de l'autre site : le pointage doit quand même
        // être comparé au site assigné.
        $attendance = $this->service->register(
            $employee,
            (float) $other->latitude,
            (float) $other->longitude,
            type: AttendanceType::CheckIn,
        );

        $this->assertSame($assigned->getKey(), $attendance->work_location_id);
        $this->assertSame(AttendanceStatus::OutOfRange, $attendance->status);
    }

    /**
     * Le site de référence est résolu dans l'entreprise de l'employé.
     */
    #[Test]
    public function the_reference_location_is_resolved_for_the_employee_company(): void
    {
        $companyA = (string) Str::uuid();
        $companyB = (string) Str::uuid();

        $this->createWorkLocation($companyB, [
            'name' => 'Site entreprise B',
            'latitude' => 4.0000,
            'longitude' => 9.0000,
        ]);
        $locationA = $this->createWorkLocation($companyA, [
            'name' => 'Site entreprise A',
        ]);

        $employee = $this->createEmployee(['company_id' => $companyA]);

        // L'employé se trouve près du site de l'entreprise B.
        $attendance = $this->service->register(
            $employee,
            4.0000,
            9.0000,
            type: AttendanceType::CheckIn,
        );

        $this->assertSame($locationA->getKey(), $attendance->work_location_id);
        $this->assertSame(AttendanceStatus::OutOfRange, $attendance->status);
    }

    /**
     * L'adresse IP de la requête est journalisée sur le log brut.
     */
    #[Test]
    public function the_request_ip_address_is_recorded(): void
    {
        $employee = $this->createEmployee();
        $this->createWorkLocation($employee->company_id);

        $attendance = $this->service->register(
            $employee,
            4.0511,
            9.7679,
            ipAddress: '192.168.1.42',
            type: AttendanceType::CheckIn,
        );

        $this->assertSame('192.168.1.42', $attendance->ip_address);
    }

    /**
     * Les sites inactifs ne sont pas utilisés comme référence.
     */
    #[Test]
    public function an_inactive_location_is_ignored(): void
    {
        $employee = $this->createEmployee();
        $this->createWorkLocation($employee->company_id, ['is_active' => false]);

        $attendance = $this->service->register(
            $employee,
            4.0511,
            9.7679,
            type: AttendanceType::CheckIn,
        );

        $this->assertSame(AttendanceStatus::NoLocationDefined, $attendance->status);
        $this->assertNull($attendance->work_location_id);
    }
}
