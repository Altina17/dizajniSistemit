<?php
declare(strict_types=1);

namespace PawRescue\presentation\inventari;

use PawRescue\business\inventari\DhurimService;
use PawRescue\business\inventari\InventarService;


final class InventarController
{
    public function __construct(private InventarService $inventari, private DhurimService $dhurimet)
    {
    }

    public function shtoUshqim(array $te): array
    {
        return ['id' => $this->inventari->regjistroUshqim($te['lloji'], $te['njesia'] ?? 'kg', (float) ($te['cmimi_per_kg'] ?? 0))];
    }

    public function stok(int $ushqimId): array
    {
        return ['ushqim_id' => $ushqimId, 'sasia_totale' => $this->inventari->sasiaTotale($ushqimId)];
    }

    public function regjistroDhurim(array $te): array
    {
        return $this->dhurimet->regjistroDhurim(
            $te['donator'], (int) $te['ushqim_id'], (float) $te['sasia'], $te['skadenca'], (float) ($te['prag_minimal'] ?? 0)
        );
    }
}