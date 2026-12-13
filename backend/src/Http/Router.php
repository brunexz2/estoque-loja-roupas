<?php
declare(strict_types=1);
namespace App\Http;
use App\Exception\HttpException;
final class Router {
    /** @var array<int,array{metodo:string,regex:string,handler:callable}> */
    private array $rotas = [];
    public function adicionar(string $metodo, string $padrao, callable $handler): void {
        $regex = preg_replace('#\{id\}#', '(?P<id>\d+)', $padrao);
        $this->rotas[] = ['metodo' => $metodo, 'regex' => '#^' . $regex . '$#', 'handler' => $handler];
    }
    public function despachar(Request $req): Response {
        $caminhoExiste = false;
        foreach ($this->rotas as $rota) {
            if (preg_match($rota['regex'], $req->caminho, $m)) {
                if ($rota['metodo'] !== $req->metodo) { $caminhoExiste = true; continue; }
                $id = isset($m['id']) ? (int)$m['id'] : null;
                return ($rota['handler'])($req, $id);
            }
        }
        if ($caminhoExiste)
            throw new HttpException(405, 'method_not_allowed', 'Método não permitido para esta rota.');
        throw new HttpException(404, 'route_not_found', 'Rota não encontrada.');
    }
}
