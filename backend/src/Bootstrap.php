<?php

declare(strict_types=1);

namespace App;

use App\Config\Config;
use App\Controller\AuthController;
use App\Controller\PessoaController;
use App\Controller\VendaController;
use App\Database\Connection;
use App\Domain\PessoaValidator;
use App\Http\Cors;
use App\Http\ErrorHandler;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Repository\PdoPessoaRepository;
use App\Repository\PdoVendaRepository;
use App\Service\AuthenticationService;
use App\Service\PessoaService;
use App\Service\VendaService;
use RuntimeException;
use Throwable;

/**
 * Composition root: monta as dependências e orquestra o ciclo
 * requisição → roteamento → resposta.
 * Mapeamento de erros e rotas ficam em ErrorHandler e Routes.
 */
final class Bootstrap
{
    public function __construct(private readonly ErrorHandler $errorHandler = new ErrorHandler())
    {
    }

    public function handle(): Response
    {
        $request = Request::fromGlobals();
        $corsHeaders = (new Cors(Config::corsAllowedOrigins()))->headersFor($request);

        try {
            if ($request->method() !== 'OPTIONS' && $this->usesSession($request->path())) {
                $this->startSession();
            }

            if ($request->method() === 'OPTIONS') {
                $response = Response::noContent();
            } elseif ($this->requiresAuthentication($request->path())) {
                $response = AuthController::unauthorized();
            } else {
                $response = $this->router()->dispatch($request);
            }
        } catch (Throwable $exception) {
            $response = $this->errorHandler->toResponse($exception);
        }

        return $response->withHeaders($corsHeaders);
    }

    private function router(): Router
    {
        $router = new Router();

        // A fábrica adia a criação do controller (e da conexão PDO) até que
        // uma rota de /pessoas seja realmente despachada.
        Routes::register(
            $router,
            fn (): PessoaController => new PessoaController($this->pessoaService()),
            fn (): VendaController => new VendaController($this->vendaService()),
            fn (): AuthController => new AuthController(new AuthenticationService(
                Config::loginUsername(),
                Config::loginPassword(),
            )),
        );

        return $router;
    }

    private function pessoaService(): PessoaService
    {
        $pdo = Connection::create(
            Config::databaseDsn(),
            Config::databaseUser(),
            Config::databasePassword(),
        );

        return new PessoaService(new PdoPessoaRepository($pdo), new PessoaValidator());
    }

    private function vendaService(): VendaService
    {
        $pdo = Connection::create(
            Config::databaseDsn(),
            Config::databaseUser(),
            Config::databasePassword(),
        );

        return new VendaService(new PdoVendaRepository($pdo));
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => Config::sessionCookieSecure(),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        if (!session_start()) {
            throw new RuntimeException('Não foi possível iniciar a sessão.');
        }
    }

    private function usesSession(string $path): bool
    {
        return in_array($path, ['/auth/login', '/auth/session', '/auth/logout'], true)
            || preg_match('#^/(?:pessoas|vendas)(?:/|$)#', $path) === 1;
    }

    private function requiresAuthentication(string $path): bool
    {
        return preg_match('#^/(?:pessoas|vendas)(?:/|$)#', $path) === 1
            && !isset($_SESSION['authenticated']);
    }
}
