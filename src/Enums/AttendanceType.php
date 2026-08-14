<?php

namespace VnusWilliams\GeoCheckin\Enums;

/**
 * Type d'événement de pointage enregistré par un employé.
 */
enum AttendanceType: string
{
    /** Arrivée de l'employé sur le site de travail. */
    case CheckIn = 'check_in';

    /** Départ de l'employé du site de travail. */
    case CheckOut = 'check_out';

    /**
     * Libellé lisible du type de pointage.
     */
    public function label(): string
    {
        return match ($this) {
            self::CheckIn => 'Arrivée',
            self::CheckOut => 'Départ',
        };
    }
}
