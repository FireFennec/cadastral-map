<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Client\WfsClient;
use App\Controller\ParcelController;
use App\Parser\GmlParser;
use App\Service\GeometryService;
use App\Service\ParcelService;

$parcelService = new ParcelService(
    new WfsClient(),
    new GmlParser(),
    new GeometryService()
);

$controller = new ParcelController($parcelService);

$controller->show($_GET);