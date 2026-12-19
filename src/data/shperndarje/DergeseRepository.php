<?php
declare(strict_types=1);

namespace PawRescue\data\shperndarje;

use DateTimeImmutable;
use PDO;

final class DergeseRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function ruajDergese(Dergese $d): int
    {
        $this->pdo->prepare('INSERT INTO dergesa (data, statusi, vullnetar_id) VALUES (?, ?, ?)')
            ->execute([$d->data->format('Y-m-d'), $d->statusi, $d->vullnetarId]);
        return (int) $this->pdo->lastInsertId();
    }

    public function statusi(int $id): ?string
    {
        $st = $this->pdo->prepare('SELECT statusi FROM dergesa WHERE id = ?');
        $st->execute([$id]);
        $vlera = $st->fetchColumn();
        return $vlera === false ? null : (string) $vlera;
    }

    public function perditesoStatusin(int $id, string $statusi): void
    {
        $this->pdo->prepare('UPDATE dergesa SET statusi = ? WHERE id = ?')->execute([$statusi, $id]);
    }

    public function ruajVullnetar(Vullnetar $v): int
    {
        $this->pdo->prepare('INSERT INTO vullnetare (emri, telefoni) VALUES (?, ?)')->execute([$v->emri, $v->telefoni]);
        return (int) $this->pdo->lastInsertId();
    }

    public function listoDergesat(): array
    {
        return array_map(
            fn (array $r) => new Dergese(new DateTimeImmutable($r['data']), $r['statusi'], $r['vullnetar_id'] !== null ? (int) $r['vullnetar_id'] : null, (int) $r['id']),
            $this->pdo->query('SELECT * FROM dergesa ORDER BY id')->fetchAll()
        );
    }
}