<?php
declare(strict_types=1);


require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../src/bootstrap.php';

use PawRescue\common\StokIPamjaftueshemException;

$gabime = 0;
function pohoj(string $emri, bool $kushti): void
{
    global $gabime;
    echo ($kushti ? '[OK]   ' : '[FAIL] '), $emri, "\n";
    $kushti || $gabime++;
}

function aplikacion(): array
{
    $app = aplikacionITestit();
    $id = $app['inventari']->regjistroUshqim('Ushqim', 'kg');
    $app['inventarController']->regjistroDhurim([
        'donator' => ['tipi' => 'individ', 'emri' => 'Arta', 'kontakti' => 'a@x.test', 'mbiemri' => 'K'],
        'ushqim_id' => $id, 'sasia' => 50, 'skadenca' => date('Y-m-d', strtotime('+1 year')), 'prag_minimal' => 10,
    ]);
    $str = $app['shperndarja']->regjistroStrehimore('S', 'Adresa', 10);
    return [$app, $id, $str];
}


[$app, $uid, $sid] = aplikacion();
pohoj('Dhurimi shton stokun', abs($app['inventari']->sasiaTotale($uid) - 50.0) < 1e-9);


try {
    $app['inventari']->zbritStokun($uid, 80);
    pohoj('Zbritja mbi stokun hedh përjashtim', false);
} catch (StokIPamjaftueshemException) {
    pohoj('Zbritja mbi stokun hedh përjashtim', true);
}
pohoj('Stoku mbetet i pandryshuar pas dështimit', abs($app['inventari']->sasiaTotale($uid) - 50.0) < 1e-9);


$app['inventari']->zbritStokun($uid, 45);
pohoj('Observer njoftohet kur stoku bie nën prag', count($app['observer']->mesazhet) === 1);


[$app, $uid, $sid] = aplikacion();
$shp = $app['shperndarja'];
$k1 = $shp->krijoKerkese($sid, [['ushqim_id' => $uid, 'sasia' => 30]]);
$k2 = $shp->krijoKerkese($sid, [['ushqim_id' => $uid, 'sasia' => 30]]);
try {
    $shp->krijoDergese([$k1, $k2]);   // 60 > 50
    pohoj('Dërgesa me stok të pamjaftueshëm refuzohet', false);
} catch (StokIPamjaftueshemException) {
    pohoj('Dërgesa me stok të pamjaftueshëm refuzohet', true);
}
pohoj('Asgjë nuk ndryshon pas refuzimit', abs($app['inventari']->sasiaTotale($uid) - 50.0) < 1e-9 && count($shp->merrNevojatPaPlotesuara()) === 2);
$d = $shp->krijoDergese([$k1]);
pohoj('Dërgesa e vlefshme zbret stokun', abs($app['inventari']->sasiaTotale($uid) - 20.0) < 1e-9);
try {
    $shp->njoftoMbiDergese($d, 'e_dorezuar');   // kalim i palejuar: e_planifikuar → e_dorezuar
    pohoj('Kalimi i palejuar i statusit refuzohet', false);
} catch (\PawRescue\common\PawRescueException) {
    pohoj('Kalimi i palejuar i statusit refuzohet', true);
}
$shp->njoftoMbiDergese($d, 'ne_rruge');
$shp->njoftoMbiDergese($d, 'e_dorezuar');
pohoj('Dërgesa e dorëzuar: kërkesa del nga të pa plotësuarat', count($shp->merrNevojatPaPlotesuara()) === 1);
try {
    $shp->krijoDergese([]);
    pohoj('Dërgesa pa kërkesa refuzohet', false);
} catch (\InvalidArgumentException) {
    pohoj('Dërgesa pa kërkesa refuzohet', true);
}


$q1 = $shp->regjistroQen($sid, 'A', 10.0, 3);
$q2 = $shp->regjistroQen($sid, 'B', 10.0, 12, 'veshka');
pohoj('Strategy: racioni bazë', abs($shp->llogaritRacionin($q1) - 250.0) < 1e-9);
pohoj('Strategy: racioni me kushte të veçanta +20%', abs($shp->llogaritRacionin($q2) - 300.0) < 1e-9);


$app = aplikacionITestit();
$uid = $app['inventari']->regjistroUshqim('Ushqim', 'kg');
$sid = $app['shperndarja']->regjistroStrehimore('S', 'Adresa', 10);
$kid = $app['shperndarja']->krijoKerkese($sid, [['ushqim_id' => $uid, 'sasia' => 30]]);
$rez = $app['inventarController']->regjistroDhurim([
    'donator' => ['tipi' => 'individ', 'emri' => 'Besa', 'kontakti' => 'b@x.test', 'mbiemri' => 'M'],
    'ushqim_id' => $uid, 'sasia' => 40, 'skadenca' => date('Y-m-d', strtotime('+1 year')),
]);
pohoj('A -> B: dhurimi sugjeron kërkesën që tani mund të plotësohet', $rez['kerkesa_qe_plotesohen'] === [$kid]);


pohoj('Factory krijon DonatorKompani', \PawRescue\business\inventari\DonatorFactory::krijo(['tipi' => 'kompani', 'emri' => 'X', 'kontakti' => 'k', 'numri_fiskal' => '1']) instanceof \PawRescue\data\inventari\DonatorKompani);

echo $gabime === 0 ? "\nTë gjitha testet kaluan.\n" : "\n$gabime test(e) dështuan.\n";
exit($gabime === 0 ? 0 : 1);