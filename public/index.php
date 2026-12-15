<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../src/bootstrap.php';

use PawRescue\common\Auth;
use PawRescue\common\PawRescueException;

header('Content-Type: application/json; charset=utf-8');

if (!Auth::lejohet($_SERVER['HTTP_X_API_TOKEN'] ?? null)) {
    http_response_code(401);
    echo json_encode(['gabim' => 'Token i pavlefshëm (header X-Api-Token).']);
    exit;
}

$app = ndertoAplikacionin();
$inv = $app['inventarController'];
$shp = $app['shperndarjeController'];

$metoda = $_SERVER['REQUEST_METHOD'];
$rruga = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/', '/');
$te = json_decode(file_get_contents('php://input') ?: '[]', true) ?? [];

try {
    $dergo = match (true) {
        $metoda === 'POST' && $rruga === '/ushqime'            => $inv->shtoUshqim($te),
        $metoda === 'POST' && $rruga === '/dhurime'            => $inv->regjistroDhurim($te),
        $metoda === 'GET'  && preg_match('#^/stok/(\d+)$#', $rruga, $m) === 1 => $inv->stok((int) $m[1]),
        $metoda === 'POST' && $rruga === '/strehimore'         => $shp->shtoStrehimore($te),
        $metoda === 'POST' && $rruga === '/qen'                => $shp->shtoQen($te),
        $metoda === 'GET'  && preg_match('#^/qen/(\d+)/racion$#', $rruga, $m) === 1 => $shp->racioni((int) $m[1]),
        $metoda === 'POST' && $rruga === '/kerkesa'            => $shp->krijoKerkese($te),
        $metoda === 'GET'  && $rruga === '/kerkesa/te-hapura'  => $shp->nevojatPaPlotesuara(),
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
