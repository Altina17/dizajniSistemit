<?php
declare(strict_types=1);

namespace PawRescue\business\inventari;


interface InventarServiceInterface
{
    

    public function kontrolloDisponueshmerine(int $ushqimId, float $sasia): bool;

    
    public function zbritStokun(int $ushqimId, float $sasia): void;
}