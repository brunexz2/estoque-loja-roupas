<?php
declare(strict_types=1);
namespace App\Controller;
use App\Http\Request;
use App\Http\Response;
use App\Service\ProdutoService;
final class ProdutoController {
    public function __construct(private ProdutoService $service) {}
    public function listar(Request $req): Response {
        return new Response(200, $this->service->listar(
            $req->queryInt('pagina', 1), $req->queryInt('por_pagina', 10),
            $req->queryTexto('busca'), $req->queryTexto('categoria'), $req->queryTexto('tamanho')));
    }
    public function buscar(Request $req, int $id): Response {
        return new Response(200, ['data' => $this->service->buscar($id)]);
    }
    public function criar(Request $req): Response {
        $p = $this->service->criar($req->json());
        return new Response(201, ['data' => $p], ['Location' => '/produtos/' . $p['id']]);
    }
    public function atualizar(Request $req, int $id): Response {
        return new Response(200, ['data' => $this->service->atualizar($id, $req->json())]);
    }
    public function excluir(Request $req, int $id): Response {
        $this->service->excluir($id);
        return new Response(204);
    }
    public function resumo(Request $req): Response {
        return new Response(200, ['data' => $this->service->resumo()]);
    }
}
