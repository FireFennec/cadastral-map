<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Client\WfsClient;

$client = new WfsClient();

try {
    $response = $client->fetchParcels(
        50.4370,
        15.3510,
        50.4371,
        15.3511
    );

    echo $response;
} catch (\RuntimeException $exception) {
    echo $exception->getMessage();
}