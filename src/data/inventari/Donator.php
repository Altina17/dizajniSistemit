<?php
declare(strict_types=1);

namespace PawRescue\data\inventari;


abstract class Donator
{
    public function __construct(
        public readonly string $emri,
        public readonly string $kontakti,
        public ?int $id = null,
    ) {
    }

    abstract public function tipi(): string;
}