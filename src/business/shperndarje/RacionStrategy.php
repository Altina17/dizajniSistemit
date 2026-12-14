<?php
declare(strict_types=1);

namespace PawRescue\business\shperndarje;

use PawRescue\data\shperndarje\Qen;

/** DESIGN PATTERN: Strategy. Çdo algoritëm llogarit racionin ditor në gram. */
interface RacionStrategy
{
    /** Pas-kusht: kthen gram/ditë >= 0. */
    public function llogarit(Qen $qen): float;
}
