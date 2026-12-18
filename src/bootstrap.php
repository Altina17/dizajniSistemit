<?php
declare(strict_types=1);

use PawRescue\business\inventari\DhurimService;
use PawRescue\business\inventari\InventarService;
use PawRescue\business\inventari\NjoftimStokuObserver;
use PawRescue\business\shperndarje\ShperndarjeService;
use PawRescue\common\Config;
use PawRescue\common\Database;
use PawRescue\data\inventari\DhurimRepository;
use PawRescue\data\inventari\StokRepository;
use PawRescue\data\shperndarje\DergeseRepository;
use PawRescue\data\shperndarje\KerkeseRepository;
use PawRescue\data\shperndarje\StrehimoreRepository;
use PawRescue\presentation\inventari\InventarController;
use PawRescue\presentation\shperndarje\ShperndarjeController;


function ndertoAplikacionin(?string $dsn = null): array
{
    $pdo = Database::lidh($dsn);


    $stoqet = new StokRepository($pdo);
    $inventari = new InventarService($stoqet, $pdo);
    $observer = new NjoftimStokuObserver();
    $inventari->attach($observer);

    
    $shperndarja = new ShperndarjeService(
        new StrehimoreRepository($pdo), new KerkeseRepository($pdo), new DergeseRepository($pdo), $inventari, $pdo
    );

    
    $dhurimet = new DhurimService(new DhurimRepository($pdo), $stoqet, $pdo, $inventari, $shperndarja);

    return [
        'pdo' => $pdo,
        'inventari' => $inventari,
        'observer' => $observer,
        'shperndarja' => $shperndarja,
        'inventarController' => new InventarController($inventari, $dhurimet),
        'shperndarjeController' => new ShperndarjeController($shperndarja),
    ];
}


function aplikacionITestit(): array
{
    $app = ndertoAplikacionin(Config::merr('db_dsn_test'));
    Database::pastro($app['pdo']);
    return $app;
}