<?php
declare(strict_types=1);

namespace PawRescue\business\shperndarje;

use PawRescue\data\shperndarje\Strehimore;
use PawRescue\data\shperndarje\Qen;
use PawRescue\data\shperndarje\ArtikullKerkese;
use PawRescue\data\shperndarje\Kerkese;
use PawRescue\data\shperndarje\Dergese;
use PawRescue\data\shperndarje\Vullnetar;
use DateTimeImmutable;
use InvalidArgumentException;
use PawRescue\business\inventari\InventarServiceInterface;
use PawRescue\common\PawRescueException;
use PawRescue\common\StokIPamjaftueshemException;
use PawRescue\data\shperndarje\DergeseRepository;
use PawRescue\data\shperndarje\KerkeseRepository;
use PawRescue\data\shperndarje\StrehimoreRepository;
use PDO;

final class ShperndarjeService implements ShperndarjeServiceInterface
{
    public function __construct(
        private StrehimoreRepository $strehimoret,
        private KerkeseRepository $kerkesat,
        private DergeseRepository $dergesat,
        private InventarServiceInterface $inventari,
        private PDO $pdo,
    ) {
    }

    public function regjistroStrehimore(string $emri, string $adresa, int $kapaciteti, ?string $kontakti = null): int
    {
        if ($kapaciteti <= 0) {
            throw new InvalidArgumentException('Kapaciteti duhet të jetë pozitiv.');
        }
        return $this->strehimoret->ruajStrehimore(new Strehimore($emri, $adresa, $kapaciteti, $kontakti));
    }

    public function regjistroQen(int $strehimoreId, string $emri, float $pesha, int $mosha, ?string $kushteTeVecanta = null): int
    {
        if ($pesha <= 0) {
            throw new InvalidArgumentException('Pesha duhet të jetë pozitive.');
        }
        return $this->strehimoret->ruajQen(new Qen($strehimoreId, $emri, $pesha, $mosha, $kushteTeVecanta));
    }

    public function regjistroVullnetar(string $emri, string $telefoni): int
    {
        return $this->dergesat->ruajVullnetar(new Vullnetar($emri, $telefoni));
    }

    public function krijoKerkese(int $strehimoreId, array $artikujt): int
    {
        if ($artikujt === []) {
            throw new InvalidArgumentException('Kërkesa duhet të ketë të paktën një artikull.');
        }
        $entitetet = [];
        foreach ($artikujt as $a) {
            if ((float) $a['sasia'] <= 0) {
                throw new InvalidArgumentException('Sasia e artikullit duhet të jetë pozitive.');
            }
            $entitetet[] = new ArtikullKerkese((int) $a['ushqim_id'], (float) $a['sasia']);
        }
        return $this->kerkesat->ruaj(new Kerkese($strehimoreId, $entitetet, new DateTimeImmutable('today')));
    }

    public function nevojatSiTeDhena(): array
    {
        return array_map(fn (Kerkese $k) => [
            'id' => $k->id,
            'strehimore_id' => $k->strehimoreId,
            'data' => $k->data->format('Y-m-d'),
            'artikujt' => array_map(fn (ArtikullKerkese $a) => ['ushqim_id' => $a->ushqimId, 'sasia' => $a->sasia], $k->artikujt),
        ], $this->merrNevojatPaPlotesuara());
    }

    public function merrNevojatPaPlotesuara(): array
    {
        return $this->kerkesat->tePaPlotesuara();
    }

    public function krijoDergese(array $kerkeseIds, ?int $vullnetarId = null): int
    {
        $kerkeseIds = array_values(array_unique($kerkeseIds));
        if ($kerkeseIds === []) {
            throw new InvalidArgumentException('Dërgesa duhet të ketë të paktën një kërkesë.');
        }
        $kerkesat = array_map(fn (int $id) => $this->kerkesat->gjej($id) ?? throw new PawRescueException("Kërkesa #$id nuk ekziston."), $kerkeseIds);
        foreach ($kerkesat as $k) {
            if ($k->statusi !== Kerkese::E_RE) {
                throw new PawRescueException("Kërkesa #{$k->id} nuk është 'e_re'.");
            }
        }
        $nevojat = [];
        foreach ($kerkesat as $k) {
            foreach ($k->artikujt as $a) {
                $nevojat[$a->ushqimId] = ($nevojat[$a->ushqimId] ?? 0.0) + $a->sasia;
            }
        }
        foreach ($nevojat as $ushqimId => $sasia) {
            if (!$this->inventari->kontrolloDisponueshmerine($ushqimId, $sasia)) {
                throw new StokIPamjaftueshemException("Stok i pamjaftueshëm për ushqimin #$ushqimId (nevojiten $sasia).");
            }
        }

        $this->pdo->beginTransaction();
        try {
            foreach ($nevojat as $ushqimId => $sasia) {
                $this->inventari->zbritStokun($ushqimId, $sasia);
            }
            $dergese = new Dergese(new DateTimeImmutable('today'), Dergese::E_PLANIFIKUAR, $vullnetarId);
            $dergese->id = $this->dergesat->ruajDergese($dergese);
            foreach ($kerkesat as $k) {
                $this->kerkesat->lidhMeDergese((int) $k->id, $dergese->id, Kerkese::E_PLANIFIKUAR);
            }
            $this->pdo->commit();
            return $dergese->id;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function njoftoMbiDergese(int $dergeseId, string $statusi): string
    {
        $lejuara = [Dergese::E_PLANIFIKUAR, Dergese::NE_RRUGE, Dergese::E_DOREZUAR];
        if (!in_array($statusi, $lejuara, true)) {
            throw new InvalidArgumentException("Status i pavlefshëm: $statusi");
        }
        $aktual = $this->dergesat->statusi($dergeseId)
            ?? throw new PawRescueException("Dërgesa #$dergeseId nuk ekziston.");
        $kalimeTeLejuara = [
            Dergese::E_PLANIFIKUAR => [Dergese::NE_RRUGE],
            Dergese::NE_RRUGE => [Dergese::E_DOREZUAR],
            Dergese::E_DOREZUAR => [],
        ];
        if (!in_array($statusi, $kalimeTeLejuara[$aktual] ?? [], true)) {
            throw new PawRescueException("Kalim i palejuar i statusit: $aktual → $statusi.");
        }
        $this->dergesat->perditesoStatusin($dergeseId, $statusi);
        if ($statusi === Dergese::E_DOREZUAR) {
            $this->kerkesat->vendosStatusinPerDergese($dergeseId, Kerkese::E_PLOTESUAR);
        }
        return "Dërgesa #$dergeseId: $statusi";
    }

    public function llogaritRacionin(int $qenId): float
    {
        $qen = $this->strehimoret->gjejQen($qenId) ?? throw new PawRescueException("Qeni #$qenId nuk ekziston.");
        return RacionCalculator::per($qen)->racioniDitor($qen);
    }

    public function listoStrehimoret(): array
    {
        return array_map(fn (Strehimore $s) => [
            'id' => $s->id, 'emri' => $s->emri, 'adresa' => $s->adresa, 'kapaciteti' => $s->kapaciteti, 'kontakti' => $s->kontakti,
        ], $this->strehimoret->listoStrehimoret());
    }

    public function perditesoStrehimore(int $id, string $emri, string $adresa, int $kapaciteti, ?string $kontakti = null): void
    {
        if ($kapaciteti <= 0) {
            throw new InvalidArgumentException('Kapaciteti duhet të jetë pozitiv.');
        }
        $this->strehimoret->gjejStrehimore($id) ?? throw new PawRescueException("Strehimorja #$id nuk ekziston.");
        $this->strehimoret->perditesoStrehimore(new Strehimore($emri, $adresa, $kapaciteti, $kontakti, $id));
    }

    public function fshiStrehimore(int $id): void
    {
        $this->strehimoret->gjejStrehimore($id) ?? throw new PawRescueException("Strehimorja #$id nuk ekziston.");
        try {
            $this->strehimoret->fshiStrehimore($id);
        } catch (\PDOException) {
            throw new PawRescueException("Strehimorja #$id nuk mund të fshihet, sepse ka qen ose kërkesa.");
        }
    }

    public function listoQente(): array
    {
        return array_map(fn (Qen $q) => [
            'id' => $q->id, 'strehimore_id' => $q->strehimoreId, 'emri' => $q->emri, 'pesha' => $q->pesha,
            'mosha' => $q->mosha, 'kushte' => $q->kushteTeVecanta, 'racioni' => RacionCalculator::per($q)->racioniDitor($q),
        ], $this->strehimoret->listoQente());
    }

    public function listoDergesat(): array
    {
        return array_map(fn (Dergese $d) => [
            'id' => $d->id, 'data' => $d->data->format('Y-m-d'), 'statusi' => $d->statusi, 'vullnetar_id' => $d->vullnetarId,
        ], $this->dergesat->listoDergesat());
    }
}