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
            if (!$this->isPointInRing(
                $lat,
                $lon,
                $polygon['exterior']
            )) {
                continue;
            }

            $insideHole = false;

            foreach ($polygon['interiors'] as $interior) {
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
}