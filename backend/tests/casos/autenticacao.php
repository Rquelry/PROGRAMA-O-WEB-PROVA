<?php

declare(strict_types=1);

function testeAuthHttp(): int
{
    $semSessao = requisitar(URL . '/pessoas');
    $vendasSemSessao = requisitar(URL . '/vendas');
    $credenciais = corpo(api('GET', '/auth/demo-credentials'))['data'] ?? [];
    $loginInvalido = requisitar(
        URL . '/auth/login',
        'POST',
        json_encode(['username' => 'errado', 'password' => 'errada']),
        ['Content-Type' => 'application/json'],
    );
    $sessao = api('GET', '/auth/session');
    $logout = api('POST', '/auth/logout', []);
    $aposLogout = api('GET', '/auth/session');

    afirmarIgual(401, $semSessao['status'], 'protege os cadastros sem sessão');
    afirmarIgual(401, $vendasSemSessao['status'], 'protege as vendas sem sessão');
    afirmarIgual(401, $loginInvalido['status'], 'recusa credenciais incorretas');
    afirmarIgual(200, $sessao['status'], 'mantém sessão após login');
    afirmarIgual(204, $logout['status'], 'encerra a sessão');
    afirmarIgual(401, $aposLogout['status'], 'invalida a sessão encerrada');
    afirmarIgual(getenv('APP_LOGIN_USERNAME') ?: '', $credenciais['username'] ?? '', 'exibe usuário de demonstração');
    afirmarIgual(getenv('APP_LOGIN_PASSWORD') ?: '', $credenciais['password'] ?? '', 'exibe senha de demonstração');

    return 8;
}
