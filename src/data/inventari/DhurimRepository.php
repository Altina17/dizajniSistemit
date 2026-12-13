<?php
declare(strict_types=1);

namespace PawRescue\data\inventari;

use PDO;

final class DhurimRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function ruajDonator(Donator $d): int
    {
        $st = $this->pdo->prepare('INSERT INTO donatore (tipi, emri, kontakti, mbiemri, numri_fiskal) VALUES (?, ?, ?, ?, ?)');
        $st->execute([
            $d->tipi(), $d->emri, $d->kontakti,
            $d instanceof DonatorIndividual ? $d->mbiemri : null,
            $d instanceof DonatorKompani ? $d->numriFiskal : null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function ruajDhurim(Dhurim $d): int
    {
        $st = $this->pdo->prepare('INSERT INTO dhurime (donator_id, ushqim_id, sasia, data) VALUES (?, ?, ?, ?)');
        $st->execute([$d->donatorId, $d->ushqimId, $d->sasia, $d->data->format('Y-m-d')]);
        return (int) $this->pdo->lastInsertId();
    }
}