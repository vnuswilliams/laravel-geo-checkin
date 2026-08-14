<?php

namespace VnusWilliams\GeoCheckin\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use VnusWilliams\GeoCheckin\Enums\AttendanceStatus;

/**
 * Synthèse journalière des présences : une ligne par employé et par jour.
 *
 * @property string $id
 * @property string $employee_id
 * @property string|null $work_location_id
 * @property Carbon $date
 * @property Carbon|null $check_in_at
 * @property Carbon|null $check_out_at
 * @property AttendanceStatus|null $check_in_status
 * @property AttendanceStatus|null $check_out_status
 * @property int|null $worked_minutes
 */
class AttendanceDay extends Model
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
            'date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'check_in_status' => AttendanceStatus::class,
            'check_out_status' => AttendanceStatus::class,
            'worked_minutes' => 'integer',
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
     * Restreint la requête à une période donnée (colonne date).
     */
    public function scopeBetween(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween('date', [$from, $to]);
    }

    /**
     * Restreint la requête aux jours dont un pointage a le statut donné.
     */
    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('check_in_status', $status)
            ->orWhere('check_out_status', $status));
    }

    /**
     * Site de travail du jour.
     */
    public function workLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class);
    }

    /**
     * Employé concerné par cette synthèse (modèle configuré par l'application).
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(config('geo-checkin.models.employee'));
    }
}
