<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Client\WfsClient;
use App\Model\Parcel;
use App\Parser\GmlParser;
use App\Service\GeometryService;
use App\Service\ParcelService;
use PHPUnit\Framework\TestCase;

class ParcelServiceTest extends TestCase
{
    private ParcelService $parcelService;

    protected function setUp(): void
    {
        $xml = file_get_contents(
            __DIR__ . '/../Fixtures/parcel.gml'
        );

        self::assertNotFalse($xml);

        $wfsClient = $this->createMock(WfsClient::class);

        $wfsClient
            ->expects(self::once())
            ->method('fetchParcels')
            ->willReturn($xml);

        $this->parcelService = new ParcelService(
            $wfsClient,
            new GmlParser(),
            new GeometryService()
        );
    }

    public function testFindsParcelByCoordinates(): void
    {
        $parcel = $this->parcelService
            ->findByCoordinates(2.0, 2.0);

        self::assertInstanceOf(Parcel::class, $parcel);
        self::assertSame('CP.123456', $parcel->id);
        self::assertSame('1171', $parcel->label);
    }

    public function testReturnsNullOutsideParcel(): void
    {
        $parcel = $this->parcelService
            ->findByCoordinates(12.0, 12.0);

        self::assertNull($parcel);
    }

    public function testReturnsNullInsideParcelHole(): void
    {
        $parcel = $this->parcelService
            ->findByCoordinates(5.0, 5.0);

        self::assertNull($parcel);
    }
}