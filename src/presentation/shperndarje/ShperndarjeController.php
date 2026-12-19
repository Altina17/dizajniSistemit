<?php
declare(strict_types=1);

namespace PawRescue\presentation\shperndarje;

use PawRescue\business\shperndarje\ShperndarjeService;

final class ShperndarjeController
{
    public function __construct(private ShperndarjeService $sherbimi)
    {
    }

    public function shtoStrehimore(array $te): array
    {
        return ['id' => $this->sherbimi->regjistroStrehimore($te['emri'], $te['adresa'], (int) $te['kapaciteti'], $te['kontakti'] ?? null)];
    }

    public function shtoQen(array $te): array
    {
        return ['id' => $this->sherbimi->regjistroQen((int) $te['strehimore_id'], $te['emri'], (float) $te['pesha'], (int) $te['mosha'], $te['kushte'] ?? null)];
    }

    public function krijoKerkese(array $te): array
    {
        return ['id' => $this->sherbimi->krijoKerkese((int) $te['strehimore_id'], $te['artikujt'] ?? [])];
    }

    public function nevojatPaPlotesuara(): array
    {
        return $this->sherbimi->nevojatSiTeDhena();
    }

    public function krijoDergese(array $te): array
    {
        return ['id' => $this->sherbimi->krijoDergese(array_map('intval', $te['kerkesat'] ?? []), isset($te['vullnetar_id']) ? (int) $te['vullnetar_id'] : null)];
    }

    public function ndryshoStatusin(int $dergeseId, array $te): array
    {
        return ['mesazhi' => $this->sherbimi->njoftoMbiDergese($dergeseId, $te['statusi'])];
    }

    public function racioni(int $qenId): array
    {
        return ['qen_id' => $qenId, 'gram_ne_dite' => $this->sherbimi->llogaritRacionin($qenId)];
    }

    public function strehimoret(): array
    {
        return $this->sherbimi->listoStrehimoret();
    }

    public function perditesoStrehimore(int $id, array $te): array
    {
        $this->sherbimi->perditesoStrehimore($id, $te['emri'], $te['adresa'], (int) $te['kapaciteti'], $te['kontakti'] ?? null);
        return ['mesazhi' => "Strehimorja #$id u përditësua."];
    }

    public function fshiStrehimore(int $id): array
    {
        $this->sherbimi->fshiStrehimore($id);
        return ['mesazhi' => "Strehimorja #$id u fshi."];
    }

    public function qente(): array
    {
        return $this->sherbimi->listoQente();
    }

    public function dergesat(): array
    {
        return $this->sherbimi->listoDergesat();
    }
}