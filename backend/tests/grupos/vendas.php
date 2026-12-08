<?php

declare(strict_types=1);

use App\Exception\ValidationException;
use App\Http\VendaPresenter;
use App\Repository\PdoVendaRepository;
use App\Service\VendaService;

function testeVendaService(): int
{
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec(
        'CREATE TABLE vendas (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            cliente TEXT NOT NULL,
            produto TEXT NOT NULL,
            quantidade INTEGER NOT NULL,
            valor_unitario_centavos INTEGER NOT NULL,
            criado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )',
    );

    $service = new VendaService(new PdoVendaRepository($pdo));
    $venda = $service->criar([
        'cliente' => 'Ana Souza',
        'produto' => 'Caderno',
        'quantidade' => '3',
        'valor_unitario' => '10,99',
    ]);
    afirmarIgual(3297, $venda->totalCentavos(), 'calcula total com centavos sem arredondamento');
    $apresentada = VendaPresenter::toArray($venda);
    afirmarIgual('10.99', $apresentada['valor_unitario'], 'formata o valor unitário para a API');
    afirmarIgual('32.97', $apresentada['total'], 'formata o total para a API');
    afirmarIgual(1, count($service->listar()), 'persiste e lista a venda');

    $erro = capturar(static fn () => $service->criar([
        'cliente' => 'A',
        'produto' => '',
        'quantidade' => '0',
        'valor_unitario' => '0',
    ]));
    afirmar('recusa venda inválida', $erro instanceof ValidationException);
    afirmarIgual(
        ['cliente', 'produto', 'quantidade', 'valor_unitario'],
        array_keys($erro->fields()),
        'devolve todos os erros dos campos de venda',
    );

    return 6;
}
