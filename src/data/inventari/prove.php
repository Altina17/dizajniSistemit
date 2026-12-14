<?php
require 'vendor/autoload.php';

use PawRescue\common\Database;
use PawRescue\common\StokIPamjaftueshemException;
use PawRescue\data\inventari\{StokRepository, Stok};
use PawRescue\business\inventari\{InventarService, NjoftimStokuObserver, DonatorFactory};

$pdo = Database::lidh('sqlite::memory:');
$stoqet = new StokRepository($pdo);
$inventari = new InventarService($stoqet, $pdo);
$vezhguesi = new NjoftimStokuObserver();
$inventari->attach($vezhguesi);

$uid = $inventari->regjistroUshqim('Granula', 'kg');
$stoqet->shtoStok(new Stok($uid, 50, new DateTimeImmutable('+10 days'), 20));
$stoqet->shtoStok(new Stok($uid, 30, new DateTimeImmutable('+60 days'), 20));
echo 'Stoku: ' . $inventari->sasiaTotale($uid) . PHP_EOL;

$inventari->zbritStokun($uid, 65);
echo 'Pas zbritjes 65: ' . $inventari->sasiaTotale($uid) . PHP_EOL;
echo 'Njoftimi: ' . ($vezhguesi->mesazhet[0] ?? 'asnjë') . PHP_EOL;

try {
    $inventari->zbritStokun($uid, 100);
} catch (StokIPamjaftueshemException $e) {
    echo 'Refuzuar: ' . $e->getMessage() . PHP_EOL;
}

echo 'Factory: ' . DonatorFactory::krijo(['tipi' => 'kompani', 'emri' => 'PetShop', 'kontakti' => 'info@petshop.com'])->tipi() . PHP_EOL;