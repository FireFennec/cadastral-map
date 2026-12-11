<?php

declare(strict_types=1);

namespace App\Service;

use App\Client\WfsClient;
use App\Parser\GmlParser;
use App\Model\Parcel;

class ParcelService
{
    private const BBOX_OFFSET = 0.0001;

    public function __construct(
        private readonly WfsClient $wfsClient,
        private readonly GmlParser $gmlParser,
        private readonly GeometryService $geometryService
    ) {
    }

    public function findByCoordinates(
        float $lat,
        float $lon
    ): ?Parcel {
        $xml = $this->wfsClient->fetchParcels(
            $lat - self::BBOX_OFFSET,
            $lon - self::BBOX_OFFSET,
            $lat + self::BBOX_OFFSET,
            $lon + self::BBOX_OFFSET
        );

        $parcels = $this->gmlParser->parse($xml);

        foreach ($parcels as $parcel) {
            if ($this->geometryService->containsPoint(
                $parcel,
                $lat,
                $lon
            )) {
                return $parcel;
            }
        }

        return null;
    }
}