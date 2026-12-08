<?php

declare(strict_types=1);

/**
 * Suíte HTTP: o contrato visto de fora, como o frontend vê.
 *
 *   php backend/tests/rodar.php
 *   docker compose --profile testes run --rm testes
 *
 * Roda contra o container já no ar (APP_URL) e contra o banco de verdade.
 * Os casos ficam em casos/crud.php e casos/protocolo.php; o apoio (pedido,
 * CPF novo, pessoa descartável) em apoioHttp.php.
 */

require __DIR__ . '/assertivas.php';
require __DIR__ . '/http.php';
require __DIR__ . '/apoioHttp.php';
require __DIR__ . '/casos/crud.php';
require __DIR__ . '/casos/vendas.php';
require __DIR__ . '/casos/autenticacao.php';
require __DIR__ . '/casos/protocolo.php';

define('URL', rtrim(getenv('APP_URL') ?: 'http://localhost:8081', '/'));
define('ORIGEM', getenv('ORIGEM_PERMITIDA') ?: 'http://localhost:8080');

$login = requisitar(
    URL . '/auth/login',
    'POST',
    json_encode([
        'username' => getenv('APP_LOGIN_USERNAME') ?: '',
        'password' => getenv('APP_LOGIN_PASSWORD') ?: '',
    ]),
    ['Content-Type' => 'application/json'],
);

if ($login['status'] !== 200 || !isset($login['cabecalhos']['set-cookie'])) {
    throw new RuntimeException('Não foi possível iniciar a sessão para os testes HTTP.');
}

define('API_COOKIE', explode(';', $login['cabecalhos']['set-cookie'], 2)[0]);

$testes = [
    'health' => 'testeHealth',
    'lista' => 'testeLista',
    'vendas' => 'testeVendasHttp',
    'criar' => 'testeCriar',
    'criar inválido' => 'testeCriarInvalido',
    'cpf repetido' => 'testeCpfRepetido',
    'buscar' => 'testeBuscar',
    'atualizar' => 'testeAtualizar',
    'remover' => 'testeRemover',
    'rota inexistente' => 'testeRotaInexistente',
    'método não permitido' => 'testeMetodoNaoPermitido',
    'json inválido' => 'testeJsonInvalido',
    'tipo de conteúdo' => 'testeTipoDeConteudo',
    'tipo de conteúdo sem caixa' => 'testeTipoDeConteudoSemCaixa',
    'id não numérico' => 'testeIdNaoNumerico',
    'cors' => 'testeCors',
    'conteúdo json' => 'testeConteudoJson',
    'autenticação' => 'testeAuthHttp',
];

$inicio = hrtime(true);
$falhas = 0;
$casos = 0;

foreach ($testes as $nome => $funcao) {
    try {
        $quantos = $funcao();
        $casos += $quantos;
        echo "ok    $nome ($quantos casos)\n";
    } catch (Throwable $erro) {
        $falhas++;
        echo "FALHA $nome\n      "
            . str_replace("\n", "\n      ", $erro->getMessage()) . "\n";
    }
}

$duracao = (hrtime(true) - $inicio) / 1e6;

echo "\n" . count($testes) . " testes, $casos casos, $falhas falha(s) em "
    . number_format($duracao, 1, ',', '.') . " ms\n";

exit($falhas === 0 ? 0 : 1);
