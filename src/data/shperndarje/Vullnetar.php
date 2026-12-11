<?php
declare(strict_types=1);

namespace PawRescue\data\shperndarje;

final class Vullnetar
{
    public function __construct(public readonly string $emri, public readonly string $telefoni, public ?int $id = null)
    {
    }
}
