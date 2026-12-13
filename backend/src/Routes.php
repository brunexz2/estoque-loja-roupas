<?php
declare(strict_types=1);
namespace App;
use App\Controller\MovimentacaoController;
use App\Controller\PrecificacaoController;
use App\Controller\ProdutoController;
use App\Http\Response;
use App\Http\Router;
final class Routes {
    public static function registrar(
        ProdutoController $produtos,
        MovimentacaoController $movimentacoes,
        PrecificacaoController $precificacao,
    ): Router {
        $r = new Router();
        $r->adicionar('GET', '/health', fn() => new Response(200, ['data' => ['status' => 'ok']]));
        $r->adicionar('GET', '/resumo', fn($req) => $produtos->resumo($req));
        $r->adicionar('GET', '/produtos', fn($req) => $produtos->listar($req));
        $r->adicionar('GET', '/produtos/{id}', fn($req, $id) => $produtos->buscar($req, $id));
        $r->adicionar('POST', '/produtos', fn($req) => $produtos->criar($req));
        $r->adicionar('PUT', '/produtos/{id}', fn($req, $id) => $produtos->atualizar($req, $id));
        $r->adicionar('DELETE', '/produtos/{id}', fn($req, $id) => $produtos->excluir($req, $id));
        $r->adicionar('GET', '/movimentacoes', fn($req) => $movimentacoes->listar($req));
        $r->adicionar('GET', '/movimentacoes/{id}', fn($req, $id) => $movimentacoes->buscar($req, $id));
        $r->adicionar('POST', '/movimentacoes', fn($req) => $movimentacoes->criar($req));
        $r->adicionar('DELETE', '/movimentacoes/{id}', fn($req, $id) => $movimentacoes->excluir($req, $id));
        // Ferramenta nova, que não existe no sistema-base:
        $r->adicionar('POST', '/ferramentas/precificacao', fn($req) => $precificacao->calcular($req));
        return $r;
    }
}
