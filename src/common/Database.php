<?php
declare(strict_types=1);

namespace PawRescue\common;

use PDO;


final class Database
{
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
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS ushqime (
    id INTEGER PRIMARY KEY AUTOINCREMENT, lloji TEXT NOT NULL, njesia TEXT NOT NULL, cmimi_per_kg REAL NOT NULL DEFAULT 0);
CREATE TABLE IF NOT EXISTS stoqe (
    id INTEGER PRIMARY KEY AUTOINCREMENT, ushqim_id INTEGER NOT NULL REFERENCES ushqime(id),
    sasia REAL NOT NULL, data_skadences TEXT NOT NULL, prag_minimal REAL NOT NULL DEFAULT 0);
CREATE TABLE IF NOT EXISTS donatore (
    id INTEGER PRIMARY KEY AUTOINCREMENT, tipi TEXT NOT NULL, emri TEXT NOT NULL, kontakti TEXT NOT NULL,
    mbiemri TEXT NULL, numri_fiskal TEXT NULL);
CREATE TABLE IF NOT EXISTS dhurime (
    id INTEGER PRIMARY KEY AUTOINCREMENT, donator_id INTEGER NOT NULL REFERENCES donatore(id),
    ushqim_id INTEGER NOT NULL REFERENCES ushqime(id), sasia REAL NOT NULL, data TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS strehimore (
    id INTEGER PRIMARY KEY AUTOINCREMENT, emri TEXT NOT NULL, adresa TEXT NOT NULL,
    kapaciteti INTEGER NOT NULL, kontakti TEXT NULL);
CREATE TABLE IF NOT EXISTS qen (
    id INTEGER PRIMARY KEY AUTOINCREMENT, strehimore_id INTEGER NOT NULL REFERENCES strehimore(id),
    emri TEXT NOT NULL, pesha REAL NOT NULL, mosha INTEGER NOT NULL, kushte_te_vecanta TEXT NULL);
CREATE TABLE IF NOT EXISTS vullnetare (
    id INTEGER PRIMARY KEY AUTOINCREMENT, emri TEXT NOT NULL, telefoni TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS dergesa (
    id INTEGER PRIMARY KEY AUTOINCREMENT, data TEXT NOT NULL, statusi TEXT NOT NULL,
    vullnetar_id INTEGER NULL REFERENCES vullnetare(id));
CREATE TABLE IF NOT EXISTS kerkesa (
    id INTEGER PRIMARY KEY AUTOINCREMENT, strehimore_id INTEGER NOT NULL REFERENCES strehimore(id),
    data TEXT NOT NULL, statusi TEXT NOT NULL, dergese_id INTEGER NULL REFERENCES dergesa(id));
CREATE TABLE IF NOT EXISTS artikuj_kerkese (
    id INTEGER PRIMARY KEY AUTOINCREMENT, kerkese_id INTEGER NOT NULL REFERENCES kerkesa(id),
    ushqim_id INTEGER NOT NULL REFERENCES ushqime(id), sasia REAL NOT NULL);
SQL);
    }
}