<?php

declare(strict_types=1);

namespace App\Tests\Unit\Parser;

use App\Model\Parcel;
use App\Parser\GmlParser;
use PHPUnit\Framework\TestCase;

class GmlParserTest extends TestCase
{
    private GmlParser $parser;
    private string $xml;

    protected function setUp(): void
    {
        $this->parser = new GmlParser();

        $xml = file_get_contents(
            __DIR__ . '/../../Fixtures/parcel.gml'
        );

        self::assertNotFalse($xml);

        $this->xml = $xml;
    }

    public function testParsesParcel(): void
    {
        $parcels = $this->parser->parse($this->xml);

        self::assertCount(1, $parcels);
        self::assertInstanceOf(Parcel::class, $parcels[0]);
    }

    public function testParsesParcelAttributes(): void
    {
        $parcel = $this->parser->parse($this->xml)[0];

        self::assertSame('CP.123456', $parcel->id);
        self::assertSame('1171', $parcel->label);
        self::assertSame(13077.0, $parcel->area);
        self::assertSame('659541-1171', $parcel->nationalReference);
        self::assertSame('Jičín', $parcel->municipality);
        self::assertSame('Jičín', $parcel->cadastralZone);
    }

    public function testParsesExteriorCoordinates(): void
    {
        $parcel = $this->parser->parse($this->xml)[0];

        self::assertCount(1, $parcel->polygons);

        self::assertSame(
            [
                [0.0, 0.0],
                [0.0, 10.0],
                [10.0, 10.0],
                [10.0, 0.0],
                [0.0, 0.0]
            ],
            $parcel->polygons[0]['exterior']
        );
    }

    public function testParsesInteriorCoordinates(): void
    {
        $parcel = $this->parser->parse($this->xml)[0];

        self::assertCount(
            1,
            $parcel->polygons[0]['interiors']
        );

        self::assertSame(
            [
                [4.0, 4.0],
                [4.0, 6.0],
                [6.0, 6.0],
                [6.0, 4.0],
                [4.0, 4.0]
            ],
            $parcel->polygons[0]['interiors'][0]
        );
    }

    public function testRejectsEmptyXml(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->parser->parse('');
    }

    public function testRejectsInvalidXml(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->parser->parse('<invalid>');
    }

    public function testRejectsUnexpectedResponse(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->parser->parse('<ExceptionReport/>');
    }

    public function testReturnsEmptyArrayForEmptyCollection(): void
    {
        $xml = '<wfs:FeatureCollection
        xmlns:wfs="http://www.opengis.net/wfs/2.0">
        </wfs:FeatureCollection>';

        self::assertSame([], $this->parser->parse($xml));
    }

    public function testRejectsUnclosedPolygon(): void
    {
        $xml = str_replace(
            '10 0',
            '10 0',
            $this->xml
        );

        $xml = preg_replace(
            '/0 0\s*<\/gml:posList>/',
            '1 1</gml:posList>',
            $xml,
            1
        );

        self::assertIsString($xml);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Polygon ring is not closed.');

        $this->parser->parse($xml);
    }

    public function testRejectsOutOfRangeCoordinates(): void
    {
        $xml = str_replace('0 10', '150 10', $this->xml);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Coordinate out of range.');

        $this->parser->parse($xml);
    }

    public function testRejectsNonNumericCoordinates(): void
    {
        $xml = str_replace('0 10', 'abc 10', $this->xml);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid coordinate value.');

        $this->parser->parse($xml);
    }
}