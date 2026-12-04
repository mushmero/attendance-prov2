<?php

declare(strict_types=1);

namespace App\Services;

class GeofenceService
{
    private const EARTH_RADIUS_METERS = 6371000.0;

    /**
     * Calculate the great-circle distance in meters between two GPS coordinates (Haversine formula).
     */
    public function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $lat1Rad = deg2rad($lat1);
        $lng1Rad = deg2rad($lng1);
        $lat2Rad = deg2rad($lat2);
        $lng2Rad = deg2rad($lng2);

        $latDelta = $lat2Rad - $lat1Rad;
        $lngDelta = $lng2Rad - $lng1Rad;

        $a = sin($latDelta / 2) ** 2
            + cos($lat1Rad) * cos($lat2Rad) * (sin($lngDelta / 2) ** 2);

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return self::EARTH_RADIUS_METERS * $c;
    }

    /**
     * Determine whether coordinates ($lat1, $lng1) lie within $radiusMeters of ($lat2, $lng2).
     */
    public function isWithinRadius(float $lat1, float $lng1, float $lat2, float $lng2, int $radiusMeters): bool
    {
        if ($radiusMeters < 0) {
            return false;
        }

        return $this->distanceMeters($lat1, $lng1, $lat2, $lng2) <= (float) $radiusMeters;
    }
}
