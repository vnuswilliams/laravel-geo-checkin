<?php

namespace VnusWilliams\GeoCheckin\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use VnusWilliams\GeoCheckin\Enums\AttendanceStatus;
use VnusWilliams\GeoCheckin\Enums\AttendanceType;
use VnusWilliams\GeoCheckin\Models\Attendance;
use VnusWilliams\GeoCheckin\Models\AttendanceDay;
use VnusWilliams\GeoCheckin\Models\WorkLocation;

/**
 * Point d'entrée unique pour enregistrer un pointage de présence.
 *
 * Il valide la distance GPS par rapport au site de travail, crée le log brut
 * dans la table `attendances` et met à jour la synthèse journalière de la
 * table `attendance_days` (une ligne par employé et par jour).
 */
class CheckinService
{
    /**
     * Crée le service avec le calculateur de distance GPS.
     */
    public function __construct(
        protected GeoDistanceService $geoDistanceService,
    ) {}

    /**
     * Enregistre un pointage (arrivée ou départ) pour un employé.
     *
     * @param  Model  $employee  Modèle employé (typiquement App\Models\Employee).
     * @param  float  $latitude  Latitude GPS renvoyée par le navigateur.
     * @param  float  $longitude  Longitude GPS renvoyée par le navigateur.
     * @param  float|null  $accuracyMeters  Précision GPS renvoyée par le navigateur, en mètres.
     * @param  AttendanceType|string  $type  Type de pointage : check_in ou check_out.
     * @param  string|null  $ipAddress  Adresse IP de la requête (anti-triche indicatif).
     * @return Attendance Le log brut du pointage enregistré.
     */
    public function register(
        Model $employee,
        float $latitude,
        float $longitude,
        ?float $accuracyMeters = null,
        AttendanceType|string $type = AttendanceType::CheckIn,
        ?string $ipAddress = null,
    ): Attendance {
        $type = $type instanceof AttendanceType ? $type : AttendanceType::from($type);

        return DB::transaction(function () use ($employee, $latitude, $longitude, $accuracyMeters, $type, $ipAddress): Attendance {
            $location = $this->resolveWorkLocation($employee);

            [$status, $distanceMeters] = $this->determineStatus($location, $latitude, $longitude, $accuracyMeters);

            $attendance = Attendance::create([
                'employee_id' => $employee->getKey(),
                'work_location_id' => $location?->getKey(),
                'type' => $type,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'distance_meters' => $distanceMeters,
                'accuracy_meters' => $accuracyMeters,
                'status' => $status,
                'ip_address' => $ipAddress ?? request()->ip(),
                'recorded_at' => now(),
            ]);

            $this->updateAttendanceDay($employee, $location, $type, $status);

            return $attendance;
        });
    }

    /**
     * Résout le site de travail de référence pour l'employé.
     *
     * Priorité :
     * 1. Le site assigné directement à l'employé via sa relation `workLocation` (si active).
     * 2. Le premier site actif de son entreprise (`company_id` de l'employé).
     * 3. Le premier site actif globalement.
     *
     * @return WorkLocation|null Le site de référence, ou null si aucun n'est défini.
     */
    protected function resolveWorkLocation(Model $employee): ?WorkLocation
    {
        if (method_exists($employee, 'workLocation')) {
            $assigned = $employee->workLocation;

            if ($assigned instanceof WorkLocation && $assigned->is_active) {
                return $assigned;
            }
        }

        $query = WorkLocation::query()->active();

        if ($companyId = $employee->getAttribute('company_id')) {
            $query->where('company_id', $companyId);
        }

        return $query->first();
    }

    /**
     * Détermine le statut du pointage et la distance calculée par rapport au site.
     *
     * @param  WorkLocation|null  $location  Site de référence, ou null.
     * @param  float  $latitude  Latitude de l'employé.
     * @param  float  $longitude  Longitude de l'employé.
     * @param  float|null  $accuracyMeters  Précision GPS du navigateur.
     * @return array{AttendanceStatus, int|null} [statut, distance en mètres (arrondie)].
     */
    protected function determineStatus(
        ?WorkLocation $location,
        float $latitude,
        float $longitude,
        ?float $accuracyMeters,
    ): array {
        if ($location === null) {
            return [AttendanceStatus::NoLocationDefined, null];
        }

        $distanceMeters = $this->geoDistanceService->distanceInMeters(
            latitude1: $latitude,
            longitude1: $longitude,
            latitude2: (float) $location->latitude,
            longitude2: (float) $location->longitude,
        );

        $status = $distanceMeters <= $location->radius_meters
            ? AttendanceStatus::Valid
            : AttendanceStatus::OutOfRange;

        if ($accuracyMeters !== null
            && $accuracyMeters > (int) config('geo-checkin.accuracy_threshold_meters', 150)) {
            $status = AttendanceStatus::Pending;
        }

        return [$status, (int) round($distanceMeters)];
    }

    /**
     * Met à jour la synthèse journalière de l'employé.
     *
     * Un seul enregistrement existe par employé et par jour : l'heure d'arrivée
     * conservée est la première, l'heure de départ et la durée travaillée sont
     * recalculées à chaque départ.
     */
    protected function updateAttendanceDay(
        Model $employee,
        ?WorkLocation $location,
        AttendanceType $type,
        AttendanceStatus $status,
    ): void {
        $now = now();

        $day = AttendanceDay::query()
            ->where('employee_id', $employee->getKey())
            ->whereDate('date', $now->toDateString())
            ->first();

        if ($day === null) {
            $day = new AttendanceDay([
                'employee_id' => $employee->getKey(),
                'date' => $now->toDateString(),
            ]);
        }

        $day->work_location_id ??= $location?->getKey();

        if ($type === AttendanceType::CheckIn) {
            $day->check_in_at ??= $now;
            $day->check_in_status = $status;
        } else {
            $day->check_out_at = $now;
            $day->check_out_status = $status;

            if ($day->check_in_at !== null) {
                $day->worked_minutes = (int) $day->check_in_at->diffInMinutes($now);
            }
        }

        $day->save();
    }
}
