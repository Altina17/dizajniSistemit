<?php
declare(strict_types=1);

namespace PawRescue\data\shperndarje;

use DateTimeImmutable;

final class Kerkese
{
    public const E_RE = 'e_re';
    public const E_PLANIFIKUAR = 'e_planifikuar';
    public const E_PLOTESUAR = 'e_plotesuar';

    public function __construct(
        public readonly int $strehimoreId,
        public readonly array $artikujt,
        public readonly DateTimeImmutable $data,
        public string $statusi = self::E_RE,
        public ?int $id = null,
    ) {
    }
}