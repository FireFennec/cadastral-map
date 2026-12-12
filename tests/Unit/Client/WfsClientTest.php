<?php

declare(strict_types=1);

namespace App\Tests\Unit\Client;

use App\Client\WfsClient;
use PHPUnit\Framework\TestCase;

class WfsClientTest extends TestCase
{
    private WfsClient $client;

    protected function setUp(): void
    {
        $this->client = new WfsClient();
    }

    public function testRequestUrlContainsCorrectEndpoint(): void
    {
        $url = $this->client->buildRequestUrl(
            50.4370, 15.3510,
            50.4371, 15.3511
        );

        self::assertStringStartsWith(
            'https://services.cuzk.gov.cz/wfs/inspire-cp-wfs.asp?',
            $url
        );
    }

    public function testRequestUrlContainsCorrectParameters(): void
    {
        $url = $this->client->buildRequestUrl(
            50.4370, 15.3510,
            50.4371, 15.3511
        );

        $query = parse_url($url, PHP_URL_QUERY);

        self::assertIsString($query);

        parse_str($query, $params);

        self::assertSame('WFS', $params['SERVICE']);
        self::assertSame('2.0.0', $params['VERSION']);
        self::assertSame('GetFeature', $params['REQUEST']);
        self::assertSame('cp:CadastralParcel', $params['TYPENAMES']);
        self::assertSame(
            'urn:ogc:def:crs:EPSG::4326',
            $params['SRSNAME']
        );
    }

    public function testRequestUrlContainsCorrectBoundingBox(): void
    {
        $url = $this->client->buildRequestUrl(
            50.4370, 15.3510,
            50.4371, 15.3511
        );

        $query = parse_url($url, PHP_URL_QUERY);

        self::assertIsString($query);

        parse_str($query, $params);

        self::assertSame(
            '50.437,15.351,50.4371,15.3511,urn:ogc:def:crs:EPSG::4326',
            $params['BBOX']
        );
    }
}