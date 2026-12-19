<?php
return [
    'db_dsn'      => 'mysql:host=127.0.0.1;port=3306;dbname=pawrescue;charset=utf8mb4',
    'db_dsn_test' => 'mysql:host=127.0.0.1;port=3306;dbname=pawrescue_test;charset=utf8mb4',
    'db_user'     => 'root',
    'db_pass'     => 'root123',

    'perdoruesit' => [
        'admin' => [
            'roli'        => 'administrator',
            'fjalekalimi' => '$2y$10$rEx3HjEANtpm7.uFnn8RLuitTQyrikx2TV.lIvMIC..e5Z.e62h9q',
            'token'       => 'ndrysho-kete-token',
        ],
        'stafi' => [
            'roli'        => 'stafStrehimore',
            'fjalekalimi' => '$2y$10$ZMZFr2BYEy2e.ZGkj0t/COfkZ2vJeR2Vo5e9suNOrZFt9v90qY1hK',
            'token'       => 'ndrysho-tokenin-e-stafit',
        ],
    ],
];