<?php
declare(strict_types=1);

namespace PawRescue\business\shperndarje;

use PawRescue\data\shperndarje\Qen;

interface RacionStrategy
{
    public function llogarit(Qen $qen): float;
}
