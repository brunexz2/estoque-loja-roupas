<?php
declare(strict_types=1);
namespace App\Repository;
use PDO;
final class PdoMovimentacaoRepository {
    public function __construct(private PDO $pdo) {}
    /** @return array{data:array,total:int} */
    public function paginar(int $limite, int $offset): array {
        $total = (int) $this->pdo->query('SELECT COUNT(*) FROM movimentacoes')->fetchColumn();
        $s = $this->pdo->prepare('SELECT m.*, p.nome AS nome_produto, p.sku AS sku_produto
            FROM movimentacoes m INNER JOIN produtos p ON p.id = m.produto_id
            ORDER BY m.id DESC LIMIT :limite OFFSET :offset');
        $s->bindValue(':limite', $limite, PDO::PARAM_INT);
        $s->bindValue(':offset', $offset, PDO::PARAM_INT);
        $s->execute();
        return ['data' => $s->fetchAll(), 'total' => $total];
    }
    public function buscar(int $id): ?array {
        $s = $this->pdo->prepare('SELECT m.*, p.nome AS nome_produto, p.sku AS sku_produto
            FROM movimentacoes m INNER JOIN produtos p ON p.id = m.produto_id WHERE m.id = :id');
        $s->execute(['id' => $id]);
        $r = $s->fetch();
        return $r === false ? null : $r;
    }
    /** @param array<string,mixed> $d */
    public function criar(array $d): int {
        $s = $this->pdo->prepare('INSERT INTO movimentacoes (produto_id, tipo, quantidade, motivo)
            VALUES (:produto_id,:tipo,:quantidade,:motivo)');
        $s->execute($d);
        return (int) $this->pdo->lastInsertId();
    }
    public function excluir(int $id): void {
        $s = $this->pdo->prepare('DELETE FROM movimentacoes WHERE id = :id');
        $s->execute(['id' => $id]);
    }
    public function produtoTemMovimentacoes(int $produtoId): bool {
        $s = $this->pdo->prepare('SELECT COUNT(*) FROM movimentacoes WHERE produto_id = :id');
        $s->execute(['id' => $produtoId]);
        return (int) $s->fetchColumn() > 0;
    }
}
