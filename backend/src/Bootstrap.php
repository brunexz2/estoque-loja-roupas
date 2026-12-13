<?php
declare(strict_types=1);
namespace App;
use App\Controller\MovimentacaoController;
use App\Controller\PrecificacaoController;
use App\Controller\ProdutoController;
use App\Database\Connection;
use App\Exception\HttpException;
use App\Http\Cors;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Repository\PdoMovimentacaoRepository;
use App\Repository\PdoProdutoRepository;
use App\Service\MovimentacaoService;
use App\Service\ProdutoService;
use PDOException;
final class Bootstrap {
    public static function criarRouter(): Router {
        $pdo = Connection::criar();
        $produtosRepo = new PdoProdutoRepository($pdo);
        $movRepo = new PdoMovimentacaoRepository($pdo);
        $produtoService = new ProdutoService($produtosRepo, $movRepo);
        $movService = new MovimentacaoService($pdo, $movRepo, $produtosRepo, $produtoService);
        return Routes::registrar(
            new ProdutoController($produtoService),
            new MovimentacaoController($movService),
            new PrecificacaoController(),
        );
    }
    public static function executar(): void {
        $req = Request::daRequisicaoAtual();
        try {
            $preflight = Cors::aplicar($req);
            if ($preflight) { $preflight->enviar(); return; }
            self::criarRouter()->despachar($req)->enviar();
        } catch (HttpException $e) {
            (new Response($e->status, ['error' => [
                'code' => $e->codigo, 'message' => $e->getMessage(), 'fields' => $e->campos,
            ]]))->enviar();
        } catch (PDOException $e) {
            error_log((string)$e);
            (new Response(500, ['error' => ['code' => 'internal_error',
                'message' => 'Erro interno ao acessar o banco de dados.', 'fields' => []]]))->enviar();
        } catch (\Throwable $e) {
            error_log((string)$e);
            (new Response(500, ['error' => ['code' => 'internal_error',
                'message' => 'Erro interno do servidor.', 'fields' => []]]))->enviar();
        }
    }
}
