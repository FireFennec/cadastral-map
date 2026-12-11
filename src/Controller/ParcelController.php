<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\ParcelService;
use RuntimeException;

class ParcelController
{
    public function __construct(
        private readonly ParcelService $parcelService
    ) {
    }

    public function show(array $query): void
    {
        $lat = filter_var(
            $query['lat'] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        $lon = filter_var(
            $query['lon'] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        if (
            $lat === false ||
            $lon === false ||
            $lat < -90 ||
            $lat > 90 ||
            $lon < -180 ||
            $lon > 180
        ) {
            $this->json([
                'error' => 'Invalid coordinates.'
            ], 400);

            return;
        }

        try {
            $parcel = $this->parcelService->findByCoordinates(
                $lat,
                $lon
            );

            if ($parcel === null) {
                $this->json([
                    'error' => 'Parcel not found.'
                ], 404);

                return;
            }

            $this->json([
                'parcel' => $parcel
            ]);

        } catch (RuntimeException $exception) {
            error_log($exception->getMessage());

            $this->json([
                'error' => 'Unable to retrieve parcel data.'
            ], 502);
        }
    }

    private function json(
        array $data,
        int $statusCode = 200
    ): void {
        http_response_code($statusCode);

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
    }
}