<?php

namespace VnusWilliams\GeoCheckin\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use VnusWilliams\GeoCheckin\Services\GeoDistanceService;

/**
 * Tests du calcul de distance GPS (formule de Haversine).
 */
class GeoDistanceServiceTest extends TestCase
{
    /**
     * La distance entre deux points identiques est nulle.
     */
    #[Test]
    public function identical_points_have_zero_distance(): void
    {
        $service = new GeoDistanceService;

        $this->assertSame(0.0, $service->distanceInMeters(4.0511, 9.7679, 4.0511, 9.7679));
    }

    /**
     * Un degré de longitude à l'équateur mesure environ 111 km.
     */
    #[Test]
    public function one_degree_at_the_equator_is_about_111_kilometers(): void
    {
        $service = new GeoDistanceService;

        $distance = $service->distanceInMeters(0.0, 0.0, 0.0, 1.0);

        $this->assertEqualsWithDelta(111195, $distance, 100);
    }

    /**
     * La distance est symétrique (A → B = B → A).
     */
    #[Test]
    public function distance_is_symmetric(): void
    {
        $service = new GeoDistanceService;

        $forward = $service->distanceInMeters(4.0511, 9.7679, 3.8480, 11.5021);
        $backward = $service->distanceInMeters(3.8480, 11.5021, 4.0511, 9.7679);

        $this->assertEqualsWithDelta($forward, $backward, 1);
    }

    /**
     * La distance entre Douala et Yaoundé est cohérente (≈ 200 km).
     */
    #[Test]
    public function douala_to_yaounde_is_around_200_kilometers(): void
    {
        $service = new GeoDistanceService;

        $distance = $service->distanceInMeters(4.0511, 9.7679, 3.8480, 11.5021);

        $this->assertEqualsWithDelta(200_000, $distance, 20_000);
    }

    /**
     * Des points plus éloignés produisent une distance plus grande.
     */
    #[Test]
    public function farther_points_give_a_larger_distance(): void
    {
        $service = new GeoDistanceService;

        $near = $service->distanceInMeters(4.0511, 9.7679, 4.0512, 9.7680);
        $far = $service->distanceInMeters(4.0511, 9.7679, 3.8480, 11.5021);

        $this->assertGreaterThan($near, $far);
    }
}
