<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Venda;
use PDO;

final class PdoVendaRepository implements VendaRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function todos(): array
    {
        $statement = $this->pdo->query(
            'SELECT id, cliente, produto, quantidade, valor_unitario_centavos
               FROM vendas
              ORDER BY id DESC',
        );

        return array_map(
            static fn (array $row): Venda => new Venda(
                (int) $row['id'],
                (string) $row['cliente'],
                (string) $row['produto'],
                (int) $row['quantidade'],
                (int) $row['valor_unitario_centavos'],
            ),
            $statement->fetchAll(),
        );
    }

    public function criar(Venda $venda): Venda
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO vendas (cliente, produto, quantidade, valor_unitario_centavos)
             VALUES (:cliente, :produto, :quantidade, :valor_unitario_centavos)',
        );
        $statement->execute([
            'cliente' => $venda->cliente(),
            'produto' => $venda->produto(),
            'quantidade' => $venda->quantidade(),
            'valor_unitario_centavos' => $venda->valorUnitarioCentavos(),
        ]);

        return $venda->comId((int) $this->pdo->lastInsertId());
    }
}
