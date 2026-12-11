<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Client\WfsClient;
use App\Parser\GmlParser;
use App\Service\GeometryService;

$client = new WfsClient();
$parser = new GmlParser();
$geometryService = new GeometryService();

try {
    $xml = $client->fetchParcels(
        50.4370,
        15.3510,
        50.4371,
        15.3511
    );

    $parcels = $parser->parse($xml);

    $parcel = $parcels[0] ?? null;

    if ($parcel === null || $parcel->id !== 'CP.1761441604') {
        throw new RuntimeException('Expected parcel not found.');
    }

    $testCases = [
        ['Inside parcel', 50.4370, 15.3510, true],
        ['Outside parcel', 50.4380, 15.3510, false],
        ['Inside first hole', 50.43688, 15.35205, false],
        ['Inside second hole', 50.436865, 15.35146, false],
    ];

    foreach ($testCases as [$name, $lat, $lon, $expected]) {
        $result = $geometryService->containsPoint(
            $parcel,
            $lat,
            $lon
        );

        echo $name . ': ';
        echo $result === $expected ? 'PASS' : 'FAIL';
        echo PHP_EOL;
    }

} catch (RuntimeException $exception) {
    echo $exception->getMessage();
}