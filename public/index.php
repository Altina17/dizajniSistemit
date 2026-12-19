<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../src/bootstrap.php';

use PawRescue\common\Auth;
use PawRescue\common\PawRescueException;

header('Content-Type: application/json; charset=utf-8');

$metoda = $_SERVER['REQUEST_METHOD'];
$rruga = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/', '/');
$te = json_decode(file_get_contents('php://input') ?: '[]', true) ?? [];

if ($metoda === 'POST' && $rruga === '/hyrja') {
    $hyrja = Auth::hyr((string) ($te['perdoruesi'] ?? ''), (string) ($te['fjalekalimi'] ?? ''));
    if ($hyrja === null) {
        http_response_code(401);
        echo json_encode(['gabim' => 'Përdoruesi ose fjalëkalimi është i gabuar.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode($hyrja, JSON_UNESCAPED_UNICODE);
    exit;
}

$roli = Auth::roli($_SERVER['HTTP_X_API_TOKEN'] ?? null);
if ($roli === null) {
    http_response_code(401);
    echo json_encode(['gabim' => 'Token i pavlefshëm (header X-Api-Token).'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!Auth::mundTe($roli, $metoda, $rruga)) {
    http_response_code(403);
    echo json_encode(['gabim' => 'Nuk keni të drejtë për këtë veprim.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$app = ndertoAplikacionin();
$inv = $app['inventarController'];
$shp = $app['shperndarjeController'];

try {
    $dergo = match (true) {
        $metoda === 'GET'  && $rruga === '/ushqime'            => $inv->listoUshqimet(),
        $metoda === 'POST' && $rruga === '/ushqime'            => $inv->shtoUshqim($te),
        $metoda === 'PUT'  && preg_match('#^/ushqime/(\d+)$#', $rruga, $m) === 1 => $inv->perditesoUshqim((int) $m[1], $te),
        $metoda === 'DELETE' && preg_match('#^/ushqime/(\d+)$#', $rruga, $m) === 1 => $inv->fshiUshqim((int) $m[1]),
        $metoda === 'POST' && $rruga === '/dhurime'            => $inv->regjistroDhurim($te),
        $metoda === 'GET'  && preg_match('#^/stok/(\d+)$#', $rruga, $m) === 1 => $inv->stok((int) $m[1]),
        $metoda === 'GET'  && $rruga === '/strehimore'         => $shp->strehimoret(),
        $metoda === 'POST' && $rruga === '/strehimore'         => $shp->shtoStrehimore($te),
        $metoda === 'PUT'  && preg_match('#^/strehimore/(\d+)$#', $rruga, $m) === 1 => $shp->perditesoStrehimore((int) $m[1], $te),
        $metoda === 'DELETE' && preg_match('#^/strehimore/(\d+)$#', $rruga, $m) === 1 => $shp->fshiStrehimore((int) $m[1]),
        $metoda === 'GET'  && $rruga === '/qen'                => $shp->qente(),
        $metoda === 'POST' && $rruga === '/qen'                => $shp->shtoQen($te),
        $metoda === 'GET'  && preg_match('#^/qen/(\d+)/racion$#', $rruga, $m) === 1 => $shp->racioni((int) $m[1]),
        $metoda === 'POST' && $rruga === '/kerkesa'            => $shp->krijoKerkese($te),
        $metoda === 'GET'  && $rruga === '/kerkesa/te-hapura'  => $shp->nevojatPaPlotesuara(),
        $metoda === 'GET'  && $rruga === '/dergesa'            => $shp->dergesat(),
        $metoda === 'POST' && $rruga === '/dergese'            => $shp->krijoDergese($te),
        $metoda === 'POST' && preg_match('#^/dergese/(\d+)/status$#', $rruga, $m) === 1 => $shp->ndryshoStatusin((int) $m[1], $te),
        default => throw new PawRescueException('Rruga nuk ekziston.'),
    };
    echo json_encode($dergo, JSON_UNESCAPED_UNICODE);
} catch (PawRescueException | InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['gabim' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['gabim' => 'Gabim i brendshëm.']);
}