<?php
declare(strict_types=1);

namespace PawRescue\common;

use PDO;


final class Database
{
    private const TABELAT = [
        'artikuj_kerkese', 'kerkesa', 'dergesa', 'vullnetare', 'qen', 'strehimore',
        'dhurime', 'donatore', 'stoqe', 'ushqime',
    ];

    public static function lidh(?string $dsn = null): PDO
    {
        $pdo = new PDO(
            $dsn ?? Config::merr('db_dsn'),
            Config::merr('db_user'),
            Config::merr('db_pass'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        self::krijoSkemen($pdo);
        return $pdo;
    }

    
    public static function krijoSkemen(PDO $pdo): void
    {
        $tabelat = [
            'CREATE TABLE IF NOT EXISTS ushqime (
                id INT AUTO_INCREMENT PRIMARY KEY,
                lloji VARCHAR(100) NOT NULL,
                njesia VARCHAR(20) NOT NULL,
                cmimi_per_kg DECIMAL(10,2) NOT NULL DEFAULT 0
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS stoqe (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ushqim_id INT NOT NULL,
                sasia DECIMAL(10,2) NOT NULL,
                data_skadences DATE NOT NULL,
                prag_minimal DECIMAL(10,2) NOT NULL DEFAULT 0,
                FOREIGN KEY (ushqim_id) REFERENCES ushqime(id)
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS donatore (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tipi VARCHAR(20) NOT NULL,
                emri VARCHAR(100) NOT NULL,
                kontakti VARCHAR(100) NOT NULL,
                mbiemri VARCHAR(100) NULL,
                numri_fiskal VARCHAR(50) NULL
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS dhurime (
                id INT AUTO_INCREMENT PRIMARY KEY,
                donator_id INT NOT NULL,
                ushqim_id INT NOT NULL,
                sasia DECIMAL(10,2) NOT NULL,
                data DATE NOT NULL,
                FOREIGN KEY (donator_id) REFERENCES donatore(id),
                FOREIGN KEY (ushqim_id) REFERENCES ushqime(id)
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS strehimore (
                id INT AUTO_INCREMENT PRIMARY KEY,
                emri VARCHAR(100) NOT NULL,
                adresa VARCHAR(200) NOT NULL,
                kapaciteti INT NOT NULL,
                kontakti VARCHAR(100) NULL
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS qen (
                id INT AUTO_INCREMENT PRIMARY KEY,
                strehimore_id INT NOT NULL,
                emri VARCHAR(100) NOT NULL,
                pesha DECIMAL(6,2) NOT NULL,
                mosha INT NOT NULL,
                kushte_te_vecanta VARCHAR(200) NULL,
                FOREIGN KEY (strehimore_id) REFERENCES strehimore(id)
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS vullnetare (
                id INT AUTO_INCREMENT PRIMARY KEY,
                emri VARCHAR(100) NOT NULL,
                telefoni VARCHAR(30) NOT NULL
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS dergesa (
                id INT AUTO_INCREMENT PRIMARY KEY,
                data DATE NOT NULL,
                statusi VARCHAR(20) NOT NULL,
                vullnetar_id INT NULL,
                FOREIGN KEY (vullnetar_id) REFERENCES vullnetare(id)
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS kerkesa (
                id INT AUTO_INCREMENT PRIMARY KEY,
                strehimore_id INT NOT NULL,
                data DATE NOT NULL,
                statusi VARCHAR(20) NOT NULL,
                dergese_id INT NULL,
                FOREIGN KEY (strehimore_id) REFERENCES strehimore(id),
                FOREIGN KEY (dergese_id) REFERENCES dergesa(id)
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS artikuj_kerkese (
                id INT AUTO_INCREMENT PRIMARY KEY,
                kerkese_id INT NOT NULL,
                ushqim_id INT NOT NULL,
                sasia DECIMAL(10,2) NOT NULL,
                FOREIGN KEY (kerkese_id) REFERENCES kerkesa(id),
                FOREIGN KEY (ushqim_id) REFERENCES ushqime(id)
            ) ENGINE=InnoDB',
        ];
        foreach ($tabelat as $sql) {
            $pdo->exec($sql);
        }
    }

    
    public static function pastro(PDO $pdo): void
    {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (self::TABELAT as $t) {
            $pdo->exec("TRUNCATE TABLE $t");
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}