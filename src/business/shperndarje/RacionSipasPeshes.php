<?php
declare(strict_types=1);

namespace PawRescue\business\shperndarje;

use PawRescue\data\shperndarje\Qen;

final class RacionSipasPeshes implements RacionStrategy
{
    private const GRAM_PER_KG = 25.0;

    public function llogarit(Qen $qen): float
    {
        return max(0.0, $qen->pesha * self::GRAM_PER_KG);
    }
}
