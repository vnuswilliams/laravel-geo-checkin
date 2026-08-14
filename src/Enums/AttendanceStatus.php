<?php

namespace VnusWilliams\GeoCheckin\Enums;

/**
 * Statut d'un événement de pointage.
 */
enum AttendanceStatus: string
{
    /** Le pointage est dans le rayon toléré autour du site de travail. */
    case Valid = 'valid';

    /** Le pointage est hors du rayon toléré (suspect, mais conservé pour traçabilité). */
    case OutOfRange = 'out_of_range';

    /** Aucun site de travail actif n'est défini : le pointage ne peut pas être validé. */
    case NoLocationDefined = 'no_location_defined';

    /** La précision GPS est trop faible : pointage conservé en attente de validation manuelle. */
    case Pending = 'pending';

    /**
     * Libellé lisible du statut.
     */
    public function label(): string
    {
        return match ($this) {
            self::Valid => 'Valide',
            self::OutOfRange => 'Hors zone',
            self::NoLocationDefined => 'Aucun site configuré',
            self::Pending => 'En attente de validation',
        };
    }
}
