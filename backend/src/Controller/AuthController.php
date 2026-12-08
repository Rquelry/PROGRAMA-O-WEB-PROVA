<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Service\AuthenticationService;

final class AuthController
{
    public function __construct(private readonly AuthenticationService $service)
    {
    }

    public function demoCredentials(): Response
    {
        return Response::json(['data' => $this->service->demoCredentials()]);
    }

    public function login(Request $request): Response
    {
        $dados = $request->json();
        $username = $dados['username'] ?? '';
        $password = $dados['password'] ?? '';

        if (!is_string($username) || !is_string($password)
            || !$this->service->authenticate($username, $password)
        ) {
            return Response::json([
                'error' => [
                    'code' => 'invalid_credentials',
                    'message' => 'Usuário ou senha incorretos.',
                ],
            ], 401);
        }

        session_regenerate_id(true);
        $_SESSION['authenticated'] = true;
        $_SESSION['username'] = $username;

        return Response::json(['data' => ['username' => $username]]);
    }

    public function session(): Response
    {
        if (!isset($_SESSION['authenticated'], $_SESSION['username'])) {
            return $this->unauthorized();
        }

        return Response::json(['data' => ['username' => $_SESSION['username']]]);
    }

    public function logout(): Response
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Strict',
            ]);
        }

        session_destroy();

        return Response::noContent();
    }

    public static function unauthorized(): Response
    {
        return Response::json([
            'error' => [
                'code' => 'unauthorized',
                'message' => 'Faça login para continuar.',
            ],
        ], 401);
    }
}
