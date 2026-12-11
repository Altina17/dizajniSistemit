<?php
declare(strict_types=1);

namespace PawRescue\data\shperndarje;

final class Strehimore
{
    public function __construct(
        public readonly string $emri,
        public readonly string $adresa,
        public readonly int $kapaciteti,
        public readonly ?string $kontakti = null,
        public ?int $id = null,
    ) {
    }
}
