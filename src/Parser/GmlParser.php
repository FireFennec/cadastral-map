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
    private function createXPath(string $xml): DOMXPath
    {
        $document = new DOMDocument();

        if (!$document->loadXML($xml, LIBXML_NONET)) {
            throw new RuntimeException('Invalid GML response.');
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
                id: $xpath->evaluate('string(@gml:id)', $node),
                label: $xpath->evaluate('string(cp:label)', $node),
                area: (float) $xpath->evaluate('string(cp:areaValue)', $node),
                nationalReference: $xpath->evaluate(
                    'string(cp:nationalCadastralReference)', $node
                ),
                municipality: $xpath->evaluate(
                    'string(cp:administrativeUnit/@xlink:title)', $node
                ),
                cadastralZone: $xpath->evaluate(
                    'string(cp:zoning/@xlink:title)', $node
                ),
                polygons: $this->parsePolygons($xpath, $node)
            );
        }

        return $parcels;
    }

    /**
     * @return list<array{float, float}>
     */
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

            $coordinates[] = [
                (float) $values[$i],
                (float) $values[$i + 1]
            ];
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
}