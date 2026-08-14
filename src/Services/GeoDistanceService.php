<?php

namespace VnusWilliams\GeoCheckin\Services;

/**
 * Calcul de distance entre deux points GPS à l'aide de la formule de Haversine
 * (distance à vol d'oiseau sur une sphère).
 */
class GeoDistanceService
{
    /**
     * Rayon moyen de la Terre en mètres.
     */
    private const EARTH_RADIUS_METERS = 6371000;

    /**
     * Calcule la distance en mètres entre deux points GPS.
     *
     * @param  float  $latitude1  Latitude du premier point.
     * @param  float  $longitude1  Longitude du premier point.
     * @param  float  $latitude2  Latitude du second point.
     * @param  float  $longitude2  Longitude du second point.
     * @return float Distance à vol d'oiseau en mètres.
     */
    public function distanceInMeters(
        float $latitude1,
        float $longitude1,
        float $latitude2,
        float $longitude2,
    ): float {
        $deltaLatitude = deg2rad($latitude2 - $latitude1);
        $deltaLongitude = deg2rad($longitude2 - $longitude1);

        $a = sin($deltaLatitude / 2) ** 2
            + cos(deg2rad($latitude1)) * cos(deg2rad($latitude2)) * sin($deltaLongitude / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::EARTH_RADIUS_METERS * $c;
    }
}
