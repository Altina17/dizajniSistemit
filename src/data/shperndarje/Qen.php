<?php
declare(strict_types=1);

namespace PawRescue\data\shperndarje;

final class Qen
{
    public function __construct(
        public readonly int $strehimoreId,
        public readonly string $emri,
        public readonly float $pesha,
        public readonly int $mosha,
        public readonly ?string $kushteTeVecanta = null,
        public ?int $id = null,
    ) {
    }
}
