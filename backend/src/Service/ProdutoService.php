<?php
declare(strict_types=1);
namespace App\Service;
use App\Domain\ProdutoValidator;
use App\Exception\HttpException;
use App\Repository\PdoMovimentacaoRepository;
use App\Repository\PdoProdutoRepository;
final class ProdutoService {
    public function __construct(
        private PdoProdutoRepository $produtos,
        private PdoMovimentacaoRepository $movimentacoes,
        private ProdutoValidator $validador = new ProdutoValidator(),
    ) {}
    public function listar(int $pagina, int $porPagina, string $busca, string $categoria, string $tamanho): array {
        [$pagina, $porPagina] = $this->normalizarPaginacao($pagina, $porPagina);
        $r = $this->produtos->paginar($porPagina, ($pagina - 1) * $porPagina, $busca, $categoria, $tamanho);
        return $this->pagina($r, $pagina, $porPagina, fn($p) => $this->apresentar($p));
    }
    public function buscar(int $id): array {
        $p = $this->produtos->buscar($id);
        if (!$p) throw new HttpException(404, 'not_found', 'Produto não encontrado.');
        return $this->apresentar($p);
    }
    /** @param array<string,mixed> $entrada */
    public function criar(array $entrada): array {
        $d = $this->validar($entrada);
        if ($this->produtos->buscarPorSku($d['sku']))
            throw new HttpException(409, 'sku_conflict', 'Já existe um produto com este SKU.', ['sku' => 'SKU já cadastrado.']);
        return $this->buscar($this->produtos->criar($d));
    }
    /** @param array<string,mixed> $entrada */
    public function atualizar(int $id, array $entrada): array {
        $this->buscar($id);
        $d = $this->validar($entrada);
        if ($this->produtos->buscarPorSku($d['sku'], $id))
            throw new HttpException(409, 'sku_conflict', 'Já existe um produto com este SKU.', ['sku' => 'SKU já cadastrado.']);
        $this->produtos->atualizar($id, $d);
        return $this->buscar($id);
    }
    public function excluir(int $id): void {
        $this->buscar($id);
        if ($this->movimentacoes->produtoTemMovimentacoes($id))
            throw new HttpException(409, 'integrity_conflict',
                'Produto com movimentações não pode ser excluído. Exclua as movimentações antes.');
        $this->produtos->excluir($id);
    }
    public function resumo(): array { return $this->produtos->resumo(); }
    /** @param array<string,mixed> $entrada @return array<string,mixed> */
    private function validar(array $entrada): array {
        $r = $this->validador->validar($entrada);
        if (!$r->valido())
            throw new HttpException(422, 'validation_error', 'Existem campos inválidos na requisição.', $r->erros);
        return $r->dados;
    }
    public function apresentar(array $p): array {
        $qtd = (int)$p['quantidade_estoque']; $min = (int)$p['estoque_minimo'];
        return [
            'id' => (int)$p['id'], 'nome' => $p['nome'], 'sku' => $p['sku'],
            'categoria' => $p['categoria'], 'tamanho' => $p['tamanho'], 'cor' => $p['cor'],
            'preco' => round((float)$p['preco'], 2),
            'quantidade_estoque' => $qtd, 'estoque_minimo' => $min,
            'baixo_estoque' => $qtd <= $min,
            'valor_em_estoque' => round((float)$p['preco'] * $qtd, 2),
        ];
    }
    /** @return array{0:int,1:int} */
    public function normalizarPaginacao(int $pagina, int $porPagina): array {
        return [max(1, $pagina), min(100, max(1, $porPagina ?: 10))];
    }
    public function pagina(array $r, int $pagina, int $porPagina, callable $map): array {
        $total = $r['total'];
        $totalPaginas = max(1, (int) ceil($total / $porPagina));
        return [
            'data' => array_map($map, $r['data']),
            'meta' => ['total' => $total, 'pagina' => min($pagina, $totalPaginas),
                'por_pagina' => $porPagina, 'total_paginas' => $totalPaginas,
                'tem_anterior' => $pagina > 1, 'tem_proxima' => $pagina < $totalPaginas],
        ];
    }
}
