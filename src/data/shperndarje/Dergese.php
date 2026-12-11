<?php
declare(strict_types=1);

namespace PawRescue\data\shperndarje;

use DateTimeImmutable;

final class Dergese
{
    public const E_PLANIFIKUAR = 'e_planifikuar';
    public const NE_RRUGE = 'ne_rruge';
    public const E_DOREZUAR = 'e_dorezuar';

    public function __construct(
        public readonly DateTimeImmutable $data,
        public string $statusi = self::E_PLANIFIKUAR,
        public ?int $vullnetarId = null,
        public ?int $id = null,
    ) {
    }
}
