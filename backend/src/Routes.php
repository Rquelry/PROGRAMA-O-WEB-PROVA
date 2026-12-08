<?php

declare(strict_types=1);

namespace App;

use App\Controller\AuthController;
use App\Controller\PessoaController;
use App\Controller\VendaController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;

/**
 * Tabela de rotas da API.
 * Separada do Bootstrap para que um novo endpoint não exija
 * editar a composição de dependências.
 *
 * O controller entra como fábrica (callable): só é construído quando uma rota
 * de /pessoas casa. /health e caminhos inexistentes não abrem conexão com o
 * banco.
 */
final class Routes
{
    /**
     * @param callable(): PessoaController $controller
     * @param callable(): VendaController $vendaController
     * @param callable(): AuthController $authController
     */
    public static function register(
        Router $router,
        callable $controller,
        callable $vendaController,
        callable $authController,
    ): void {
        $router->get('/health', static fn (): Response => Response::json(['status' => 'ok']));
        $router->get('/auth/demo-credentials', static fn (): Response => $authController()->demoCredentials());
        $router->get('/auth/session', static fn (): Response => $authController()->session());
        $router->post('/auth/login', static fn (Request $request): Response => $authController()->login($request));
        $router->post('/auth/logout', static fn (): Response => $authController()->logout());

        $router->get('/pessoas', static fn (): Response => $controller()->index());
        $router->post('/pessoas', static fn (Request $request): Response => $controller()->store($request));

        $router->get(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->show((int) $params['id']),
        );
        $router->put(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->update($request, (int) $params['id']),
        );
        $router->delete(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->destroy((int) $params['id']),
        );

        $router->get('/vendas', static fn (): Response => $vendaController()->index());
        $router->post('/vendas', static fn (Request $request): Response => $vendaController()->store($request));
    }
}
