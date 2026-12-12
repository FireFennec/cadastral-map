<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Model\Parcel;
use App\Service\GeometryService;
use PHPUnit\Framework\TestCase;

class GeometryServiceTest extends TestCase
{
    private GeometryService $geometryService;
    private Parcel $parcel;

    protected function setUp(): void
    {
        $this->geometryService = new GeometryService();

        $this->parcel = new Parcel(
            id: 'TEST.1',
            label: '100',
            area: 100.0,
            nationalReference: '123456-100',
            municipality: 'Test municipality',
            cadastralZone: 'Test zone',
            polygons: [
                [
                    'exterior' => [
                        [0.0, 0.0],
                        [0.0, 10.0],
                        [10.0, 10.0],
                        [10.0, 0.0],
                        [0.0, 0.0]
                    ],
                    'interiors' => [
                        [
                            [4.0, 4.0],
                            [4.0, 6.0],
                            [6.0, 6.0],
                            [6.0, 4.0],
                            [4.0, 4.0]
                        ]
                    ]
                ]
            ]
        );
    }

    public function testPointInsideParcel(): void
    {
        self::assertTrue(
            $this->geometryService->containsPoint(
                $this->parcel, 2.0, 2.0
            )
        );
    }

    public function testPointOutsideParcel(): void
    {
        self::assertFalse(
            $this->geometryService->containsPoint(
                $this->parcel, 12.0, 12.0
            )
        );
    }

    public function testPointInsideHole(): void
    {
        self::assertFalse(
            $this->geometryService->containsPoint(
                $this->parcel, 5.0, 5.0
            )
        );
    }

    public function testPointInsideParcelNearHole(): void
    {
        self::assertTrue(
            $this->geometryService->containsPoint(
                $this->parcel, 3.0, 5.0
            )
        );
    }

    public function testPointOnExteriorBoundary(): void
    {
        self::assertTrue(
            $this->geometryService->containsPoint(
                $this->parcel, 5.0, 10.0
            )
        );
    }

    public function testPointOnPolygonVertex(): void
    {
        self::assertTrue(
            $this->geometryService->containsPoint(
                $this->parcel, 10.0, 10.0
            )
        );
    }

    public function testPointOnInteriorBoundary(): void
    {
        self::assertTrue(
            $this->geometryService->containsPoint(
                $this->parcel, 5.0, 6.0
            )
        );
    }

    public function testPointJustOutsideBoundary(): void
    {
        self::assertFalse(
            $this->geometryService->containsPoint(
                $this->parcel, 5.0, 10.00001
            )
        );
    }
}