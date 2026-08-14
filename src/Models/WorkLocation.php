<?php

namespace VnusWilliams\GeoCheckin\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Site de travail de référence défini par l'entreprise (côté admin).
 *
 * @property string $id
 * @property string $company_id
 * @property string $name
 * @property float $latitude
 * @property float $longitude
 * @property int $radius_meters
 * @property bool $is_active
 */
class WorkLocation extends Model
{
    use HasUuids;

    /**
     * Tous les attributs sont assignables en masse ; la sécurité est gérée
     * par la validation dans les services / composants.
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
            'radius_meters' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Restreint la requête aux sites actifs.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Restreint la requête à une entreprise donnée.
     */
    public function scopeForCompany(Builder $query, string $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Logs bruts de pointage liés à ce site.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Synthèses journalières liées à ce site.
     */
    public function attendanceDays(): HasMany
    {
        return $this->hasMany(AttendanceDay::class);
    }
}
