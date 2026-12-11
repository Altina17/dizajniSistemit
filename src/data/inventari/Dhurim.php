<?php
declare(strict_types=1);

namespace PawRescue\data\inventari;

use DateTimeImmutable;

final class Dhurim
{
    public function __construct(
        public readonly int $donatorId,
        public readonly int $ushqimId,
        public readonly float $sasia,
        public readonly DateTimeImmutable $data,
        public ?int $id = null,
    ) {
    }
}