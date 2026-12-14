<?php

namespace App\Services;

class HaversineDistance
{
    private const EARTH_RADIUS_METERS = 6371000.0;

    public function distanceInMeters(
        float $lat1,
        float $lng1,
        float $lat2,
        float $lng2
    ): float {
        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);

        $a = sin($latDelta / 2) ** 2 
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($lngDelta / 2) ** 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::EARTH_RADIUS_METERS * $c;
    }


    public function isWithinRadius(
        float $guestLat,
        float $guestLng,
        float $restaurantLat,
        float $restaurantLng,
        int $radiusMeters
    ): bool {
        $distance = $this->distanceInMeters(
            $guestLat,
            $guestLng,
            $restaurantLat,
            $restaurantLng
        );

        return $distance <= $radiusMeters;
    }
}