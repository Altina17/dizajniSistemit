<?php
declare(strict_types=1);

namespace PawRescue\business\inventari;

use PawRescue\data\inventari\Donator;
use PawRescue\data\inventari\DonatorIndividual;
use PawRescue\data\inventari\DonatorKompani;
use InvalidArgumentException;


final class DonatorFactory
{
    public static function krijo(array $te): Donator
    {
        return match ($te['tipi'] ?? '') {
            'individ' => new DonatorIndividual($te['emri'], $te['kontakti'], $te['mbiemri'] ?? ''),
            'kompani' => new DonatorKompani($te['emri'], $te['kontakti'], $te['numri_fiskal'] ?? ''),
            default   => throw new InvalidArgumentException('Lloj i panjohur donatori: ' . ($te['tipi'] ?? '')),
        };
    }
}