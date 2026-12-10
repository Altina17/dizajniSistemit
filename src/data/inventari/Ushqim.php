<?php
declare(strict_types=1);

namespace PawRescue\data\inventari;

final class Ushqim
{
    public function __construct(
        public readonly string $lloji,
        public readonly string $njesia,
        public readonly float $cmimiPerKg = 0.0,
        public ?int $id = null,
    ) {
    }
}