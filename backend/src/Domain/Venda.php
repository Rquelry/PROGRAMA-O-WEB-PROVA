<?php

declare(strict_types=1);

namespace App\Domain;

final class Venda
{
    public function __construct(
        private readonly ?int $id,
        private readonly string $cliente,
        private readonly string $produto,
        private readonly int $quantidade,
        private readonly int $valorUnitarioCentavos,
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function cliente(): string
    {
        return $this->cliente;
    }

    public function produto(): string
    {
        return $this->produto;
    }

    public function quantidade(): int
    {
        return $this->quantidade;
    }

    public function valorUnitarioCentavos(): int
    {
        return $this->valorUnitarioCentavos;
    }

    public function totalCentavos(): int
    {
        return $this->quantidade * $this->valorUnitarioCentavos;
    }

    public function comId(int $id): self
    {
        return new self($id, $this->cliente, $this->produto, $this->quantidade, $this->valorUnitarioCentavos);
    }
}
