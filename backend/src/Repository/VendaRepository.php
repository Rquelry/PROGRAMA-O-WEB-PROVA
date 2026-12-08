<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Venda;

interface VendaRepository
{
    /** @return Venda[] */
    public function todos(): array;

    public function criar(Venda $venda): Venda;
}
