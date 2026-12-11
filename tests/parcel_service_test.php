<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Client\WfsClient;
use App\Parser\GmlParser;
use App\Service\GeometryService;
use App\Service\ParcelService;

$parcelService = new ParcelService(
    new WfsClient(),
    new GmlParser(),
    new GeometryService()
);

try {
    $parcel = $parcelService->findByCoordinates(
        50.4370,
        15.3510
    );

    if ($parcel === null) {
        throw new RuntimeException('Parcel not found.');
    }

    echo 'ID: ' . $parcel->id . PHP_EOL;
    echo 'Label: ' . $parcel->label . PHP_EOL;
    echo 'Area: ' . $parcel->area . ' m2' . PHP_EOL;
    echo 'National reference: ' . $parcel->nationalReference . PHP_EOL;
    echo 'Municipality: ' . $parcel->municipality . PHP_EOL;
    echo 'Cadastral zone: ' . $parcel->cadastralZone . PHP_EOL;

    echo 'Test: ';
    echo $parcel->id === 'CP.1761441604' ? 'PASS' : 'FAIL';
    echo PHP_EOL;

} catch (RuntimeException $exception) {
    echo $exception->getMessage() . PHP_EOL;
}