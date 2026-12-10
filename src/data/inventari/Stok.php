<?php
declare(strict_types=1);

namespace PawRescue\data\inventari;

use DateTimeImmutable;


final class Stok
{
    public function __construct(
        public readonly int $ushqimId,
        public float $sasia,
        public readonly DateTimeImmutable $dataESkadences,
        public readonly float $praguMinimal = 0.0,
        public ?int $id = null,
    ) {
    }
}