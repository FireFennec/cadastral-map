<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Client\WfsClient;
use App\Parser\GmlParser;

$client = new WfsClient();
$parser = new GmlParser();

try {
    $xml = $client->fetchParcels(
        50.4370,
        15.3510,
        50.4371,
        15.3511
    );

    $parcels = $parser->parse($xml);

    print_r($parcels);

} catch (\RuntimeException $exception) {
    echo $exception->getMessage();
}