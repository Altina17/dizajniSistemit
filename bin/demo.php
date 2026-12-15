<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../src/bootstrap.php';

$app = ndertoAplikacionin('sqlite::memory:');
$inv = $app['inventari'];
$shp = $app['shperndarja'];

$ushqimId = $inv->regjistroUshqim('Ushqim i thatë', 'kg', 2.5);
$rez = $app['inventarController']->regjistroDhurim([
    'donator' => ['tipi' => 'kompani', 'emri' => 'PetShop', 'kontakti' => 'info@petshop.test', 'numri_fiskal' => '123456789'],
    'ushqim_id' => $ushqimId, 'sasia' => 100, 'skadenca' => date('Y-m-d', strtotime('+6 months')), 'prag_minimal' => 20,
]);
echo "Dhurimi #{$rez['dhurim_id']} regjistruar.\n";
echo "Stoku pas dhurimit: ", $inv->sasiaTotale($ushqimId), " kg\n";

$strId = $shp->regjistroStrehimore('Strehimorja Prishtinë', 'Rr. Shembull 1', 40);
$qenId = $shp->regjistroQen($strId, 'Rex', 20.0, 9, 'artrit');
echo "Racioni ditor i Rex: ", $shp->llogaritRacionin($qenId), " g\n";

$k1 = $shp->krijoKerkese($strId, [['ushqim_id' => $ushqimId, 'sasia' => 50]]);
$k2 = $shp->krijoKerkese($strId, [['ushqim_id' => $ushqimId, 'sasia' => 40]]);
echo "Kërkesa të hapura: ", count($shp->merrNevojatPaPlotesuara()), "\n";

$dergeseId = $shp->krijoDergese([$k1, $k2]);
echo "Dërgesa #$dergeseId krijuar. Stoku tani: ", $inv->sasiaTotale($ushqimId), " kg\n";
foreach ($app['observer']->mesazhet as $m) {
    echo $m, "\n";
}
echo $shp->njoftoMbiDergese($dergeseId, 'ne_rruge'), "\n";
echo $shp->njoftoMbiDergese($dergeseId, 'e_dorezuar'), "\n";
