<?php
declare(strict_types=1);

namespace PawRescue\data\shperndarje;

use DateTimeImmutable;
use PDO;

final class KerkeseRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function ruaj(Kerkese $k): int
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('INSERT INTO kerkesa (strehimore_id, data, statusi) VALUES (?, ?, ?)')
                ->execute([$k->strehimoreId, $k->data->format('Y-m-d'), $k->statusi]);
            $id = (int) $this->pdo->lastInsertId();
            $st = $this->pdo->prepare('INSERT INTO artikuj_kerkese (kerkese_id, ushqim_id, sasia) VALUES (?, ?, ?)');
            foreach ($k->artikujt as $a) {
                $st->execute([$id, $a->ushqimId, $a->sasia]);
            }
            $this->pdo->commit();
            return $k->id = $id;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function gjej(int $id): ?Kerkese
    {
        $st = $this->pdo->prepare('SELECT * FROM kerkesa WHERE id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r ? $this->ndertoje($r) : null;
    }

    public function tePaPlotesuara(): array
    {
        $rreshtat = $this->pdo->query("SELECT * FROM kerkesa WHERE statusi = 'e_re' ORDER BY data ASC, id ASC")->fetchAll();
        return array_map(fn (array $r) => $this->ndertoje($r), $rreshtat);
    }

    public function lidhMeDergese(int $kerkeseId, int $dergeseId, string $statusi): void
    {
        $this->pdo->prepare('UPDATE kerkesa SET dergese_id = ?, statusi = ? WHERE id = ?')->execute([$dergeseId, $statusi, $kerkeseId]);
    }

    public function vendosStatusinPerDergese(int $dergeseId, string $statusi): void
    {
        $this->pdo->prepare('UPDATE kerkesa SET statusi = ? WHERE dergese_id = ?')->execute([$statusi, $dergeseId]);
    }

    private function ndertoje(array $r): Kerkese
    {
        $st = $this->pdo->prepare('SELECT ushqim_id, sasia FROM artikuj_kerkese WHERE kerkese_id = ?');
        $st->execute([$r['id']]);
        $artikujt = array_map(fn (array $a) => new ArtikullKerkese((int) $a['ushqim_id'], (float) $a['sasia']), $st->fetchAll());
        return new Kerkese((int) $r['strehimore_id'], $artikujt, new DateTimeImmutable($r['data']), $r['statusi'], (int) $r['id']);
    }
}
