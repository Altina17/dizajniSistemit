<?php
declare(strict_types=1);

namespace PawRescue\data\inventari;

use DateTimeImmutable;
use PDO;

final class StokRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function shtoUshqim(Ushqim $u): int
    {
        $st = $this->pdo->prepare('INSERT INTO ushqime (lloji, njesia, cmimi_per_kg) VALUES (?, ?, ?)');
        $st->execute([$u->lloji, $u->njesia, $u->cmimiPerKg]);
        return (int) $this->pdo->lastInsertId();
    }

    public function shtoStok(Stok $s): int
    {
        $st = $this->pdo->prepare('INSERT INTO stoqe (ushqim_id, sasia, data_skadences, prag_minimal) VALUES (?, ?, ?, ?)');
        $st->execute([$s->ushqimId, $s->sasia, $s->dataESkadences->format('Y-m-d'), $s->praguMinimal]);
        return (int) $this->pdo->lastInsertId();
    }

    
    public function lotetDisponueshme(int $ushqimId, DateTimeImmutable $sot): array
    {
        $st = $this->pdo->prepare(
            'SELECT * FROM stoqe WHERE ushqim_id = ? AND sasia > 0 AND data_skadences >= ? ORDER BY data_skadences ASC, id ASC'
        );
        $st->execute([$ushqimId, $sot->format('Y-m-d')]);
        return array_map(
            fn (array $r) => new Stok((int) $r['ushqim_id'], (float) $r['sasia'], new DateTimeImmutable($r['data_skadences']), (float) $r['prag_minimal'], (int) $r['id']),
            $st->fetchAll()
        );
    }

    public function perditesoSasine(int $stokId, float $sasia): void
    {
        $this->pdo->prepare('UPDATE stoqe SET sasia = ? WHERE id = ?')->execute([$sasia, $stokId]);
    }

    public function pragMinimal(int $ushqimId): float
    {
        $st = $this->pdo->prepare('SELECT COALESCE(MAX(prag_minimal), 0) FROM stoqe WHERE ushqim_id = ?');
        $st->execute([$ushqimId]);
        return (float) $st->fetchColumn();
    }
}