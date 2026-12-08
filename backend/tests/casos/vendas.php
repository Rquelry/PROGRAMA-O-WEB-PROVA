<?php

declare(strict_types=1);

function testeVendasHttp(): int
{
    $criada = api('POST', '/vendas', [
        'cliente' => 'Cliente de teste',
        'produto' => 'Produto de teste',
        'quantidade' => '2',
        'valor_unitario' => '12.50',
    ]);
    $venda = corpo($criada)['data'] ?? [];
    $lista = corpo(api('GET', '/vendas'))['data'] ?? [];
    $invalida = api('POST', '/vendas', [
        'cliente' => '',
        'produto' => '',
        'quantidade' => '0',
        'valor_unitario' => '0',
    ]);

    afirmarIgual(201, $criada['status'], 'criar venda responde 201');
    afirmarIgual('25.00', $venda['total'] ?? '', 'a API devolve o total calculado');
    afirmar('venda recém-criada aparece na listagem', count(array_filter(
        $lista,
        static fn (array $item): bool => ($item['id'] ?? null) === ($venda['id'] ?? null),
    )) === 1);
    afirmarIgual(422, $invalida['status'], 'venda inválida responde 422');

    return 4;
}
