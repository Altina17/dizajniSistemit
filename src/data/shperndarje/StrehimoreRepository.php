<?php
declare(strict_types=1);

namespace PawRescue\data\shperndarje;

use PDO;

final class StrehimoreRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function ruajStrehimore(Strehimore $s): int
    {
        $this->pdo->prepare('INSERT INTO strehimore (emri, adresa, kapaciteti, kontakti) VALUES (?, ?, ?, ?)')
            ->execute([$s->emri, $s->adresa, $s->kapaciteti, $s->kontakti]);
        return (int) $this->pdo->lastInsertId();
    }

    public function ruajQen(Qen $q): int
    {
        $this->pdo->prepare('INSERT INTO qen (strehimore_id, emri, pesha, mosha, kushte_te_vecanta) VALUES (?, ?, ?, ?, ?)')
            ->execute([$q->strehimoreId, $q->emri, $q->pesha, $q->mosha, $q->kushteTeVecanta]);
        return (int) $this->pdo->lastInsertId();
    }

    public function gjejQen(int $id): ?Qen
    {
        $st = $this->pdo->prepare('SELECT * FROM qen WHERE id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r ? new Qen((int) $r['strehimore_id'], $r['emri'], (float) $r['pesha'], (int) $r['mosha'], $r['kushte_te_vecanta'], (int) $r['id']) : null;
    }
}
