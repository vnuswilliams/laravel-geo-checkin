<?php

namespace VnusWilliams\GeoCheckin\Tests\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use VnusWilliams\GeoCheckin\Models\WorkLocation;

/**
 * Modèle employé fictif utilisé uniquement dans la suite de tests du package.
 * Il implémente Authenticatable pour pouvoir être utilisé avec actingAs().
 *
 * @property string $id
 * @property string $company_id
 * @property string|null $work_location_id
 * @property string $name
 */
class Employee extends Authenticatable
{
    use HasUuids;

    /**
     * Nom de la table des employés de test.
     */
    protected $table = 'employees';

    /**
     * Tous les attributs sont assignables en masse pour les tests.
     */
    protected $guarded = [];

    /**
     * Site de travail assigné à l'employé (optionnel).
     */
    public function workLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class);
    }
}
