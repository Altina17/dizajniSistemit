<?php
declare(strict_types=1);

namespace PawRescue\business\inventari;

use PawRescue\data\inventari\Ushqim;
use PawRescue\data\inventari\Stok;
use DateTimeImmutable;
use PawRescue\common\PawRescueException;
use PawRescue\common\StokIPamjaftueshemException;
use PawRescue\data\inventari\StokRepository;
use PDO;
use SplObserver;
use SplSubject;

final class InventarService implements InventarServiceInterface, SplSubject
{
    private array $vezhguesit = [];
    private array $njoftimiFundit = [];

    public function __construct(private StokRepository $stoqet, private PDO $pdo)
    {
    }

    public function attach(SplObserver $observer): void
    {
        $this->vezhguesit[spl_object_id($observer)] = $observer;
    }

    public function detach(SplObserver $observer): void
    {
        unset($this->vezhguesit[spl_object_id($observer)]);
    }

    public function notify(): void
    {
        foreach ($this->vezhguesit as $v) {
            $v->update($this);
        }
    }

    public function njoftimiFundit(): array
    {
        return $this->njoftimiFundit;
    }

    public function regjistroUshqim(string $lloji, string $njesia = 'kg', float $cmimiPerKg = 0.0): int
    {
        if (trim($lloji) === '') {
            throw new \InvalidArgumentException('Lloji i ushqimit nuk mund të jetë bosh.');
        }
        return $this->stoqet->shtoUshqim(new Ushqim($lloji, $njesia, $cmimiPerKg));
    }

    public function sasiaTotale(int $ushqimId): float
    {
        $sasia = 0.0;
        foreach ($this->stoqet->lotetDisponueshme($ushqimId, new DateTimeImmutable('today')) as $lot) {
            $sasia += $lot->sasia;
        }
        return $sasia;
    }

    public function kontrolloDisponueshmerine(int $ushqimId, float $sasia): bool
    {
        return $sasia > 0 && $this->sasiaTotale($ushqimId) + 1e-9 >= $sasia;
    }

    public function zbritStokun(int $ushqimId, float $sasia): void
    {
        $zotero = !$this->pdo->inTransaction();
        if ($zotero) {
            $this->pdo->beginTransaction();
        }
        try {
            $lotet = $this->stoqet->lotetDisponueshme($ushqimId, new DateTimeImmutable('today'));
            $total = array_sum(array_map(fn (Stok $l) => $l->sasia, $lotet));
            if ($sasia <= 0 || $total + 1e-9 < $sasia) {
                throw new StokIPamjaftueshemException("Stok i pamjaftueshëm për ushqimin #$ushqimId (kërkohet $sasia, ka $total).");
            }
            $mbetet = $sasia;
            foreach ($lotet as $lot) {
                $merr = min($lot->sasia, $mbetet);
                $this->stoqet->perditesoSasine((int) $lot->id, $lot->sasia - $merr);
                $mbetet -= $merr;
                if ($mbetet <= 1e-9) {
                    break;
                }
            }
            if ($zotero) {
                $this->pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($zotero && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        $mbetja = $total - $sasia;
        $prag = $this->stoqet->pragMinimal($ushqimId);
        if ($mbetja < $prag) {
            $this->njoftimiFundit = ['ushqimId' => $ushqimId, 'mbetja' => $mbetja, 'prag' => $prag];
            $this->notify();
        }
    }

    public function listoUshqimet(): array
    {
        return array_map(fn (Ushqim $u) => [
            'id' => $u->id,
            'lloji' => $u->lloji,
            'njesia' => $u->njesia,
            'cmimi_per_kg' => $u->cmimiPerKg,
            'sasia_totale' => $this->sasiaTotale((int) $u->id),
        ], $this->stoqet->listoUshqimet());
    }

    public function perditesoUshqim(int $id, string $lloji, string $njesia, float $cmimiPerKg): void
    {
        if (trim($lloji) === '') {
            throw new \InvalidArgumentException('Lloji i ushqimit nuk mund të jetë bosh.');
        }
        $this->gjejOseGabim($id);
        $this->stoqet->perditesoUshqim(new Ushqim($lloji, $njesia, $cmimiPerKg, $id));
    }

    public function fshiUshqim(int $id): void
    {
        $this->gjejOseGabim($id);
        try {
            $this->stoqet->fshiUshqim($id);
        } catch (\PDOException) {
            throw new PawRescueException("Ushqimi #$id nuk mund të fshihet, sepse përdoret në stok, dhurime ose kërkesa.");
        }
    }

    private function gjejOseGabim(int $id): Ushqim
    {
        return $this->stoqet->gjejUshqim($id) ?? throw new PawRescueException("Ushqimi #$id nuk ekziston.");
    }
}