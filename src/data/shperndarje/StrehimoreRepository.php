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

    public function listoStrehimoret(): array
    {
        return array_map(fn (array $r) => $this->strehimoreNga($r), $this->pdo->query('SELECT * FROM strehimore ORDER BY id')->fetchAll());
    }

    public function gjejStrehimore(int $id): ?Strehimore
    {
        $st = $this->pdo->prepare('SELECT * FROM strehimore WHERE id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r ? $this->strehimoreNga($r) : null;
    }

    public function perditesoStrehimore(Strehimore $s): void
    {
        $this->pdo->prepare('UPDATE strehimore SET emri = ?, adresa = ?, kapaciteti = ?, kontakti = ? WHERE id = ?')
            ->execute([$s->emri, $s->adresa, $s->kapaciteti, $s->kontakti, $s->id]);
    }

    public function fshiStrehimore(int $id): void
    {
        $this->pdo->prepare('DELETE FROM strehimore WHERE id = ?')->execute([$id]);
    }

    public function listoQente(): array
    {
        return array_map(
            fn (array $r) => new Qen((int) $r['strehimore_id'], $r['emri'], (float) $r['pesha'], (int) $r['mosha'], $r['kushte_te_vecanta'], (int) $r['id']),
            $this->pdo->query('SELECT * FROM qen ORDER BY id')->fetchAll()
        );
    }

    private function strehimoreNga(array $r): Strehimore
    {
        return new Strehimore($r['emri'], $r['adresa'], (int) $r['kapaciteti'], $r['kontakti'], (int) $r['id']);
    }
}