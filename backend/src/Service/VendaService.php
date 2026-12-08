<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Venda;
use App\Repository\VendaRepository;
use App\Exception\ValidationException;

final class VendaService
{
    public function __construct(private readonly VendaRepository $repository)
    {
    }

    /** @return Venda[] */
    public function listar(): array
    {
        return $this->repository->todos();
    }

    /** @param array<string, mixed> $dados */
    public function criar(array $dados): Venda
    {
        $cliente = $this->texto($dados, 'cliente');
        $produto = $this->texto($dados, 'produto');
        $quantidadeTexto = $this->texto($dados, 'quantidade');
        $valorTexto = str_replace(',', '.', $this->texto($dados, 'valor_unitario'));
        $erros = [];

        if (mb_strlen($cliente) < 2 || mb_strlen($cliente) > 120) {
            $erros['cliente'] = 'Informe o nome do cliente (2 a 120 caracteres).';
        }

        if (mb_strlen($produto) < 2 || mb_strlen($produto) > 120) {
            $erros['produto'] = 'Informe o produto (2 a 120 caracteres).';
        }

        if (preg_match('/^[1-9]\d{0,3}$/', $quantidadeTexto) !== 1) {
            $erros['quantidade'] = 'A quantidade deve ser um número entre 1 e 9999.';
        }

        if (preg_match('/^\d{1,6}(?:\.\d{1,2})?$/', $valorTexto) !== 1
            || (float) $valorTexto <= 0
        ) {
            $erros['valor_unitario'] = 'Informe um valor unitário maior que zero (até duas casas decimais).';
        }

        if ($erros !== []) {
            throw new ValidationException($erros);
        }

        $partesValor = explode('.', $valorTexto, 2);
        $centavos = ((int) $partesValor[0] * 100)
            + (int) str_pad($partesValor[1] ?? '', 2, '0');

        return $this->repository->criar(new Venda(
            null,
            $cliente,
            $produto,
            (int) $quantidadeTexto,
            $centavos,
        ));
    }

    /** @param array<string, mixed> $dados */
    private function texto(array $dados, string $campo): string
    {
        $valor = $dados[$campo] ?? '';

        return is_scalar($valor) ? trim((string) $valor) : '';
    }
}
