<?php
declare(strict_types=1);

namespace PawRescue\business\shperndarje;

use PawRescue\data\shperndarje\Kerkese;

interface ShperndarjeServiceInterface
{
    public function merrNevojatPaPlotesuara(): array;
    public function njoftoMbiDergese(int $dergeseId, string $statusi): string;
}
