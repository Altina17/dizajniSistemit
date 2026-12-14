<?php
declare(strict_types=1);

namespace PawRescue\business\shperndarje;

use PawRescue\data\shperndarje\Qen;

final class RacionCalculator
{
    public function __construct(private RacionStrategy $strategjia)
    {
    }

    public static function per(Qen $qen): self
    {
        $kushte = $qen->kushteTeVecanta !== null && $qen->kushteTeVecanta !== '';
        return new self($kushte ? new RacionKushteTeVecanta() : new RacionSipasPeshes());
    }

    public function vendos(RacionStrategy $s): void
    {
        $this->strategjia = $s;
    }

    public function racioniDitor(Qen $qen): float
    {
        return $this->strategjia->llogarit($qen);
    }
}
