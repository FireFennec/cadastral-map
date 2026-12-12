<?php

declare(strict_types=1);

namespace App\Parser;

use DOMDocument;
use DOMXPath;
use DOMNode;
use RuntimeException;
use App\Model\Parcel;

class GmlParser
{
    /**
     * @return Parcel[]
     */
    public function parse(string $xml): array
    {
        $xpath = $this->createXPath($xml);

        $nodes = $xpath->query(
            '/wfs:FeatureCollection/wfs:member/cp:CadastralParcel'
        );

        if ($nodes === false) {
            throw new RuntimeException('Failed to query cadastral parcels.');
        }

        $parcels = [];

        foreach ($nodes as $node) {
            $parcels[] = new Parcel(
                id: trim($xpath->evaluate('string(@gml:id)', $node)),
                label: trim($xpath->evaluate('string(cp:label)', $node)),
                area: (float) $xpath->evaluate('string(cp:areaValue)', $node),
                nationalReference: trim($xpath->evaluate('string(cp:nationalCadastralReference)', $node)),
                municipality: trim($xpath->evaluate('string(cp:administrativeUnit/@xlink:title)', $node)),
                cadastralZone: trim($xpath->evaluate('string(cp:zoning/@xlink:title)', $node)),
                polygons: $this->parsePolygons($xpath, $node)
            );
        }

        return $parcels;
    }

    /** @return list<array{float, float}> */
    private function parseCoordinates(string $posList): array
    {
        $values = preg_split('/\s+/', trim($posList));

        if (
            $values === false ||
            count($values) < 8 ||
            count($values) % 2 !== 0
        ) {
            throw new RuntimeException('Invalid polygon coordinates.');
        }

        $coordinates = [];

        for ($i = 0; $i < count($values); $i += 2) {
            if (
                !is_numeric($values[$i]) ||
                !is_numeric($values[$i + 1])
            ) {
                throw new RuntimeException('Invalid coordinate value.');
            }

            $lat = (float) $values[$i];
            $lon = (float) $values[$i + 1];

            if (
                !is_finite($lat) ||
                !is_finite($lon) ||
                $lat < -90 ||
                $lat > 90 ||
                $lon < -180 ||
                $lon > 180
            ) {
                throw new RuntimeException('Coordinate out of range.');
            }

            $coordinates[] = [$lat, $lon];
        }

        if ($coordinates[0] !== $coordinates[count($coordinates) - 1]) {
            throw new RuntimeException('Polygon ring is not closed.');
        }

        return $coordinates;
    }

    private function parsePolygons(
        DOMXPath $xpath,
        DOMNode $parcelNode
    ): array {
        $polygonNodes = $xpath->query(
            'cp:geometry//gml:Polygon',
            $parcelNode
        );

        if ($polygonNodes === false || $polygonNodes->length === 0) {
            throw new RuntimeException('Parcel geometry not found.');
        }

        $polygons = [];

        foreach ($polygonNodes as $polygonNode) {
            $exterior = $xpath->evaluate(
                'string(gml:exterior/gml:LinearRing/gml:posList)',
                $polygonNode
            );

            $interiorNodes = $xpath->query(
                'gml:interior/gml:LinearRing/gml:posList',
                $polygonNode
            );

            if ($interiorNodes === false) {
                throw new RuntimeException('Failed to query polygon interiors.');
            }

            $interiors = [];

            foreach ($interiorNodes as $interiorNode) {
                $interiors[] = $this->parseCoordinates(
                    $interiorNode->textContent
                );
            }

            $polygons[] = [
                'exterior' => $this->parseCoordinates($exterior),
                'interiors' => $interiors
            ];
        }

        return $polygons;
    }

    private function createXPath(string $xml): DOMXPath
    {
        if (trim($xml) === '') {
            throw new RuntimeException('Empty GML response.');
        }

        $document = new DOMDocument();

        $previousSetting = libxml_use_internal_errors(true);

        try {
            if (!$document->loadXML($xml, LIBXML_NONET)) {
                throw new RuntimeException('Invalid GML response.');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousSetting);
        }

        $root = $document->documentElement;

        if (
            $root === null ||
            $root->localName !== 'FeatureCollection' ||
            $root->namespaceURI !== 'http://www.opengis.net/wfs/2.0'
        ) {
            throw new RuntimeException('Unexpected WFS response.');
        }

        $xpath = new DOMXPath($document);

        $xpath->registerNamespace(
            'wfs',
            'http://www.opengis.net/wfs/2.0'
        );

        $xpath->registerNamespace(
            'cp',
            'http://inspire.ec.europa.eu/schemas/cp/4.0'
        );

        $xpath->registerNamespace(
            'gml',
            'http://www.opengis.net/gml/3.2'
        );

        $xpath->registerNamespace(
            'xlink',
            'http://www.w3.org/1999/xlink'
        );

        return $xpath;
    }
}