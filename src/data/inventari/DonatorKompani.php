<?php
declare(strict_types=1);

namespace PawRescue\data\inventari;

final class DonatorKompani extends Donator
{
    public function __construct(string $emri, string $kontakti, public readonly string $numriFiskal, ?int $id = null)
    {
        parent::__construct($emri, $kontakti, $id);
    }

    public function tipi(): string
    {
        return 'kompani';
    }
}