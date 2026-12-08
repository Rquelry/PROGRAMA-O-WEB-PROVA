<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Venda;

final class VendaPresenter
{
    /** @return array{id: int|null, cliente: string, produto: string, quantidade: int, valor_unitario: string, total: string} */
    public static function toArray(Venda $venda): array
    {
        return [
            'id' => $venda->id(),
            'cliente' => $venda->cliente(),
            'produto' => $venda->produto(),
            'quantidade' => $venda->quantidade(),
            'valor_unitario' => number_format($venda->valorUnitarioCentavos() / 100, 2, '.', ''),
            'total' => number_format($venda->totalCentavos() / 100, 2, '.', ''),
        ];
    }
}
