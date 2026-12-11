<?php

declare(strict_types=1);

namespace App\Client;

class WfsClient
{
    private const BASE_URL = 'https://services.cuzk.gov.cz/wfs/inspire-cp-wfs.asp';

    private const CRS = 'urn:ogc:def:crs:EPSG::4326';

    public function buildRequestUrl(
        float $minLat,
        float $minLon,
        float $maxLat,
        float $maxLon
    ): string {
        $params = [
            'SERVICE' => 'WFS',
            'VERSION' => '2.0.0',
            'REQUEST' => 'GetFeature',
            'TYPENAMES' => 'cp:CadastralParcel',
            'SRSNAME' => self::CRS,
            'BBOX' => implode(',', [
                $minLat,
                $minLon,
                $maxLat,
                $maxLon,
                self::CRS
            ])
        ];

        return self::BASE_URL . '?' . http_build_query($params);
    }

    public function fetchParcels(
        float $minLat,
        float $minLon,
        float $maxLat,
        float $maxLon
    ): string {
        $url = $this->buildRequestUrl(
            $minLat,
            $minLon,
            $maxLat,
            $maxLon
        );

        $curl = curl_init($url);

        if ($curl === false) {
            throw new \RuntimeException(
                'Failed to initialize cURL.'
            );
        }

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
        ]);

        $response = curl_exec($curl);

        if ($response === false) {
            throw new \RuntimeException(
                'WFS request failed: ' . curl_error($curl)
            );
        }

        $statusCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        if ($statusCode !== 200) {
            throw new \RuntimeException(
                'WFS returned HTTP status: ' . $statusCode
            );
        }

        if (trim($response) === '') {
            throw new \RuntimeException(
                'WFS returned an empty response.'
            );
        }

        return $response;
    }
}