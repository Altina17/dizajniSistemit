<?php
require 'vendor/autoload.php';

use PawRescue\data\inventari\{Ushqim, Stok, DonatorIndividual, DonatorKompani, Dhurim};

$u = new Ushqim('Granula për qen', 'kg', 2.5);
$s = new Stok(1, 100, new DateTimeImmutable('2027-03-01'), 20);
$d1 = new DonatorIndividual('Arta', 'arta@mail.com', 'Krasniqi');
$d2 = new DonatorKompani('PetShop', 'info@petshop.com', 'K12345678');
$dh = new Dhurim(1, 1, 50, new DateTimeImmutable('today'));

echo "$u->lloji, stok $s->sasia $u->njesia, skadon " . $s->dataESkadences->format('Y-m-d') . PHP_EOL;
echo "Donatorët: {$d1->tipi()}, {$d2->tipi()}" . PHP_EOL;
echo "Dhurim: $dh->sasia kg" . PHP_EOL;