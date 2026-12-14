<?php
declare(strict_types=1);

namespace PawRescue\business\inventari;

use SplObserver;
use SplSubject;


final class NjoftimStokuObserver implements SplObserver
{
    
    public array $mesazhet = [];

    public function update(SplSubject $subject): void
    {
        if ($subject instanceof InventarService) {
            $n = $subject->njoftimiFundit();
            $this->mesazhet[] = sprintf('KUJDES: ushqimi #%d ka mbetur %.2f (pragu minimal %.2f)', $n['ushqimId'], $n['mbetja'], $n['prag']);
        }
    }
}