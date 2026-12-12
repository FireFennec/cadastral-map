<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Client\WfsClient;
use App\Parser\GmlParser;
use App\Service\GeometryService;

$client = new WfsClient();
$parser = new GmlParser();
$geometryService = new GeometryService();

$lat = 50.4370;
$lon = 15.3510;
$offset = 0.0001;

for ($i = 1; $i <= 10; $i++) {
    $start = hrtime(true);

    $xml = $client->fetchParcels(
        $lat - $offset,
        $lon - $offset,
        $lat + $offset,
        $lon + $offset
    );

    $afterWfs = hrtime(true);

    $parcels = $parser->parse($xml);

    $afterParser = hrtime(true);

    $selectedParcel = null;

    foreach ($parcels as $parcel) {
        if ($geometryService->containsPoint($parcel, $lat, $lon)) {
            $selectedParcel = $parcel;
            break;
        }
    }

    $afterGeometry = hrtime(true);

    printf(
        "Test %d | WFS: %.3f ms | Parser: %.3f ms | Geometry: %.3f ms | Total: %.3f ms | Candidates: %d | Found: %s\n",
        $i,
        ($afterWfs - $start) / 1e6,
        ($afterParser - $afterWfs) / 1e6,
        ($afterGeometry - $afterParser) / 1e6,
        ($afterGeometry - $start) / 1e6,
        count($parcels),
        $selectedParcel !== null ? 'YES' : 'NO'
    );
}