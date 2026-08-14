<?php

namespace VnusWilliams\GeoCheckin\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use VnusWilliams\GeoCheckin\Enums\AttendanceStatus;
use VnusWilliams\GeoCheckin\Enums\AttendanceType;

/**
 * Log brut d'un événement de pointage (historique / preuve).
 *
 * @property string $id
 * @property string $employee_id
 * @property string|null $work_location_id
 * @property AttendanceType $type
 * @property float $latitude
 * @property float $longitude
 * @property int|null $distance_meters
 * @property int|null $accuracy_meters
 * @property AttendanceStatus $status
 * @property string|null $ip_address
 * @property Carbon $recorded_at
 */
class Attendance extends Model
{
    use HasUuids;

    /**
     * Tous les attributs sont assignables en masse ; la sécurité est gérée
     * par la validation dans les services.
     */
    protected $guarded = [];

    /**
     * Les conversions de types des attributs du modèle.
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'distance_meters' => 'integer',
            'accuracy_meters' => 'integer',
            'type' => AttendanceType::class,
            'status' => AttendanceStatus::class,
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * Restreint la requête à un employé donné.
     */
    public function scopeForEmployee(Builder $query, string $employeeId): Builder
    {
        return $query->where('employee_id', $employeeId);
    }

    /**
     * Restreint la requête à une date donnée (colonne recorded_at).
     */
    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('recorded_at', $date);
    }

    /**
     * Site de travail auquel ce pointage a été comparé.
     */
    public function workLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class);
    }

    /**
     * Employé ayant réalisé le pointage (modèle configuré par l'application).
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(config('geo-checkin.models.employee'));
    }
}
