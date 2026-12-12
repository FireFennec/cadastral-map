<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Parcel;

class GeometryService
{
    /**
     * @param list<array{float, float}> $ring
     */
    private function isPointInRing(
        float $lat,
        float $lon,
        array $ring
    ): bool {
        $inside = false;
        $count = count($ring);

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            [$latI, $lonI] = $ring[$i];
            [$latJ, $lonJ] = $ring[$j];

            $intersects =
                (($latI > $lat) !== ($latJ > $lat)) &&
                ($lon < ($lonJ - $lonI) *
                    ($lat - $latI) / ($latJ - $latI) + $lonI);

            if ($intersects) {
                $inside = !$inside;
            }
        }

        return $inside;
    }

    public function containsPoint(
        Parcel $parcel,
        float $lat,
        float $lon
    ): bool {
        foreach ($parcel->polygons as $polygon) {
            if ($this->isPointOnRing(
                $lat, $lon, $polygon['exterior']
            )) {
                return true;
            }

            if (!$this->isPointInRing(
                $lat, $lon, $polygon['exterior']
            )) {
                continue;
            }

            $insideHole = false;

            foreach ($polygon['interiors'] as $interior) {
                if ($this->isPointOnRing($lat, $lon, $interior)) {
                    return true;
                }

                if ($this->isPointInRing($lat, $lon, $interior)) {
                    $insideHole = true;
                    break;
                }
            }

            if (!$insideHole) {
                return true;
            }
        }

        return false;
    }

    private function isPointOnSegment(
        float $lat,
        float $lon,
        array $start,
        array $end
    ): bool {
        [$latA, $lonA] = $start;
        [$latB, $lonB] = $end;

        $epsilon = 1e-10;

        $deltaLat = $latB - $latA;
        $deltaLon = $lonB - $lonA;

        $length = hypot($deltaLat, $deltaLon);

        if ($length === 0.0) {
            return hypot($lat - $latA, $lon - $lonA) <= $epsilon;
        }

        $crossProduct =
            ($lat - $latA) * $deltaLon -
            ($lon - $lonA) * $deltaLat;

        if (abs($crossProduct) / $length > $epsilon) {
            return false;
        }

        return
            $lat >= min($latA, $latB) - $epsilon &&
            $lat <= max($latA, $latB) + $epsilon &&
            $lon >= min($lonA, $lonB) - $epsilon &&
            $lon <= max($lonA, $lonB) + $epsilon;
    }

    private function isPointOnRing(
        float $lat,
        float $lon,
        array $ring
    ): bool {
        $count = count($ring);

        for ($i = 1; $i < $count; $i++) {
            if ($this->isPointOnSegment(
                $lat,
                $lon,
                $ring[$i - 1],
                $ring[$i]
            )) {
                return true;
            }
        }

        return false;
    }
}