<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Venda;
use App\Http\Request;
use App\Http\Response;
use App\Http\VendaPresenter;
use App\Service\VendaService;

final class VendaController
{
    public function __construct(private readonly VendaService $service)
    {
    }

    public function index(): Response
    {
        $vendas = array_map(
            static fn (Venda $venda): array => VendaPresenter::toArray($venda),
            $this->service->listar(),
        );

        return Response::json(['data' => $vendas, 'meta' => ['total' => count($vendas)]]);
    }

    public function store(Request $request): Response
    {
        $venda = $this->service->criar($request->json());

        return Response::json(
            ['data' => VendaPresenter::toArray($venda)],
            201,
            ['Location' => '/vendas/' . $venda->id()],
        );
    }
}
