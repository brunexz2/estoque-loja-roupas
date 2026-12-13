<?php
declare(strict_types=1);
namespace App\Service;
use App\Domain\MovimentacaoValidator;
use App\Exception\HttpException;
use App\Repository\PdoMovimentacaoRepository;
use App\Repository\PdoProdutoRepository;
use PDO;
final class MovimentacaoService {
    public function __construct(
        private PDO $pdo,
        private PdoMovimentacaoRepository $movimentacoes,
        private PdoProdutoRepository $produtos,
        private ProdutoService $produtoService,
        private MovimentacaoValidator $validador = new MovimentacaoValidator(),
    ) {}
    public function listar(int $pagina, int $porPagina): array {
        [$pagina, $porPagina] = $this->produtoService->normalizarPaginacao($pagina, $porPagina);
        $r = $this->movimentacoes->paginar($porPagina, ($pagina - 1) * $porPagina);
        return $this->produtoService->pagina($r, $pagina, $porPagina, fn($m) => $this->apresentar($m));
    }
    public function buscar(int $id): array {
        $m = $this->movimentacoes->buscar($id);
        if (!$m) throw new HttpException(404, 'not_found', 'Movimentação não encontrada.');
        return $this->apresentar($m);
    }
    /** Registra entrada/saída e ajusta o estoque na mesma transação. */
    public function criar(array $entrada): array {
        $r = $this->validador->validar($entrada);
        if (!$r->valido())
            throw new HttpException(422, 'validation_error', 'Existem campos inválidos na requisição.', $r->erros);
        $d = $r->dados;
        $this->pdo->beginTransaction();
        try {
            $produto = $this->produtos->buscar($d['produto_id']);
            if (!$produto)
                throw new HttpException(422, 'validation_error', 'Produto inexistente.',
                    ['produto_id' => 'Selecione um produto cadastrado.']);
            $delta = $d['tipo'] === 'entrada' ? $d['quantidade'] : -$d['quantidade'];
            if ((int)$produto['quantidade_estoque'] + $delta < 0)
                throw new HttpException(409, 'estoque_insuficiente',
                    'Saída maior que o estoque atual (' . $produto['quantidade_estoque'] . ' peças).',
                    ['quantidade' => 'Quantidade maior que o estoque atual.']);
            $id = $this->movimentacoes->criar($d);
            $this->produtos->ajustarEstoque($d['produto_id'], $delta);
            $this->pdo->commit();
            return $this->buscar($id);
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }
    /** Excluir uma movimentação estorna o efeito dela no estoque. */
    public function excluir(int $id): void {
        $m = $this->movimentacoes->buscar($id);
        if (!$m) throw new HttpException(404, 'not_found', 'Movimentação não encontrada.');
        $this->pdo->beginTransaction();
        try {
            $produto = $this->produtos->buscar((int)$m['produto_id']);
            $delta = $m['tipo'] === 'entrada' ? -(int)$m['quantidade'] : (int)$m['quantidade'];
            if ($produto && (int)$produto['quantidade_estoque'] + $delta < 0)
                throw new HttpException(409, 'estoque_insuficiente',
                    'Não dá para estornar: o estoque ficaria negativo.');
            $this->movimentacoes->excluir($id);
            $this->produtos->ajustarEstoque((int)$m['produto_id'], $delta);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }
    public function apresentar(array $m): array {
        return [
            'id' => (int)$m['id'], 'produto_id' => (int)$m['produto_id'],
            'nome_produto' => $m['nome_produto'] ?? null, 'sku_produto' => $m['sku_produto'] ?? null,
            'tipo' => $m['tipo'], 'quantidade' => (int)$m['quantidade'],
            'motivo' => $m['motivo'], 'criado_em' => $m['criado_em'] ?? null,
        ];
    }
}
