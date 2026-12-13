<?php
declare(strict_types=1);
namespace App\Controller;
use App\Http\Request;
use App\Http\Response;
use App\Service\MovimentacaoService;
final class MovimentacaoController {
    public function __construct(private MovimentacaoService $service) {}
    public function listar(Request $req): Response {
        return new Response(200, $this->service->listar(
            $req->queryInt('pagina', 1), $req->queryInt('por_pagina', 10)));
    }
    public function buscar(Request $req, int $id): Response {
        return new Response(200, ['data' => $this->service->buscar($id)]);
    }
    public function criar(Request $req): Response {
        $m = $this->service->criar($req->json());
        return new Response(201, ['data' => $m], ['Location' => '/movimentacoes/' . $m['id']]);
    }
    public function excluir(Request $req, int $id): Response {
        $this->service->excluir($id);
        return new Response(204);
    }
}
