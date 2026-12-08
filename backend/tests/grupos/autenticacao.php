<?php

declare(strict_types=1);

use App\Service\AuthenticationService;

function testeAuthenticationService(): int
{
    $service = new AuthenticationService('professor', 'senha-demo');

    afirmarIgual(true, $service->authenticate('professor', 'senha-demo'), 'aceita as credenciais corretas');
    afirmarIgual(false, $service->authenticate('professor', 'incorreta'), 'recusa senha incorreta');
    afirmarIgual(false, $service->authenticate('outra-pessoa', 'senha-demo'), 'recusa usuário incorreto');
    afirmarIgual(
        ['username' => 'professor', 'password' => 'senha-demo'],
        $service->demoCredentials(),
        'devolve os dados de demonstração que serão apresentados na tela',
    );

    return 4;
}
