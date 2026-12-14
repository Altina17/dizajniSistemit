<?php
declare(strict_types=1);

namespace PawRescue\business\shperndarje;

use PawRescue\data\shperndarje\Qen;

final class RacionKushteTeVecanta implements RacionStrategy
{
    public function __construct(private RacionStrategy $baza = new RacionSipasPeshes())
    {
    }

    public function llogarit(Qen $qen): float
    {
        return $this->baza->llogarit($qen) * 1.2;
    }
}
