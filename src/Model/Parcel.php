<?php

declare(strict_types=1);

namespace App\Model;

class Parcel
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly float $area,
        public readonly string $nationalReference,
        public readonly string $municipality,
        public readonly string $cadastralZone,
        public readonly array $polygons
    ) {
    }
}