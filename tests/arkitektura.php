<?php
declare(strict_types=1);


const ANETARE = 2;
const RREGULLAT = [
    'presentation' => ['business', 'common'],
    'business'     => ['business', 'data', 'common'],
    'data'         => ['data', 'common'],
    'common'       => ['common'],
];

$gabime = [];
$modulet = [];
$src = realpath(__DIR__ . '/../src');

foreach (RREGULLAT as $shtresa => $lejohen) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$src/$shtresa", FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }
        $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($src) + 1));
        if ($shtresa !== 'common') {
            $modulet[$shtresa][explode('/', $rel)[1]] = true;
        }
        preg_match_all('/^use PawRescue\\\\([a-z]+)\\\\/m', file_get_contents($file->getPathname()), $m);
        foreach ($m[1] as $synuar) {
            if (!in_array($synuar, $lejohen, true)) {
                $gabime[] = "$rel (shtresa $shtresa) importon shtresën '$synuar', që nuk lejohet.";
            }
        }
    }
}

$emratE = array_map('array_keys', $modulet);
foreach ($emratE as $shtresa => $lista) {
    sort($lista);
    $emratE[$shtresa] = $lista;
}
if (count(array_unique(array_map('serialize', $emratE))) !== 1) {
    $gabime[] = 'Modulet nuk janë të njëjtë në çdo shtresë: ' . json_encode($emratE);
}
$numri = count(reset($emratE) ?: []);
if ($numri !== ANETARE) {
    $gabime[] = "Numri i moduleve ($numri) nuk është i barabartë me numrin e anëtarëve (" . ANETARE . ').';
}

if ($gabime === []) {
    echo "[OK] Rregullat shtresore dhe numri i moduleve ($numri) respektohen.\n";
    exit(0);
}
echo implode("\n", array_map(fn ($g) => "[FAIL] $g", $gabime)), "\n";
exit(1);