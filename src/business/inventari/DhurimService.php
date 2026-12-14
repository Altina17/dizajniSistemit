<?php
declare(strict_types=1);

namespace PawRescue\business\inventari;

use PawRescue\data\inventari\Stok;
use PawRescue\data\inventari\Dhurim;
use DateTimeImmutable;
use InvalidArgumentException;
use PawRescue\data\inventari\DhurimRepository;
use PawRescue\data\inventari\StokRepository;
use PawRescue\business\shperndarje\ShperndarjeServiceInterface;
use PDO;


final class DhurimService
{
    public function __construct(
        private DhurimRepository $dhurimet,
        private StokRepository $stoqet,
        private PDO $pdo,
        private InventarServiceInterface $inventari,
        private ShperndarjeServiceInterface $shperndarja,   // Moduli A kërkon shërbim nga moduli B (vetëm ndërfaqja)
    ) {
    }


    public function regjistroDhurim(array $donatorTeDhena, int $ushqimId, float $sasia, string $skadenca, float $praguMinimal = 0.0): array
    {
        if ($sasia <= 0) {
            throw new InvalidArgumentException('Sasia duhet të jetë pozitive.');
        }
        $donator = DonatorFactory::krijo($donatorTeDhena);
        $this->pdo->beginTransaction();
        try {
            $donator->id = $this->dhurimet->ruajDonator($donator);
            $dhurim = new Dhurim($donator->id, $ushqimId, $sasia, new DateTimeImmutable('today'));
            $dhurim->id = $this->dhurimet->ruajDhurim($dhurim);
            $this->stoqet->shtoStok(new Stok($ushqimId, $sasia, new DateTimeImmutable($skadenca), $praguMinimal));
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
        return ['dhurim_id' => $dhurim->id, 'kerkesa_qe_plotesohen' => $this->kerkesatQePlotesohen()];
    }

    
    private function kerkesatQePlotesohen(): array
    {
        $ids = [];
        foreach ($this->shperndarja->merrNevojatPaPlotesuara() as $kerkese) {
            $mjafton = true;
            foreach ($kerkese->artikujt as $a) {
                $mjafton = $mjafton && $this->inventari->kontrolloDisponueshmerine($a->ushqimId, $a->sasia);
            }
            if ($mjafton) {
                $ids[] = $kerkese->id;
            }
        }
        return $ids;
    }
}