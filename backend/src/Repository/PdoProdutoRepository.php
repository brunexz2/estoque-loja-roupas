<?php
declare(strict_types=1);
namespace App\Repository;
use PDO;
final class PdoProdutoRepository {
    public function __construct(private PDO $pdo) {}
    /** @return array{data:array,total:int} */
    public function paginar(int $limite, int $offset, string $busca, string $categoria, string $tamanho): array {
        $where = []; $params = [];
        if ($busca !== '') { $where[] = '(nome LIKE :busca OR sku LIKE :busca OR cor LIKE :busca)'; $params['busca'] = '%' . $busca . '%'; }
        if ($categoria !== '') { $where[] = 'categoria = :categoria'; $params['categoria'] = $categoria; }
        if ($tamanho !== '') { $where[] = 'tamanho = :tamanho'; $params['tamanho'] = $tamanho; }
        $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM produtos$sqlWhere");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();
        $stmt = $this->pdo->prepare(
            "SELECT * FROM produtos$sqlWhere ORDER BY nome ASC, tamanho ASC LIMIT :limite OFFSET :offset");
        foreach ($params as $k => $v) $stmt->bindValue(':' . $k, $v);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }
    public function buscar(int $id): ?array {
        $s = $this->pdo->prepare('SELECT * FROM produtos WHERE id = :id');
        $s->execute(['id' => $id]);
        $r = $s->fetch();
        return $r === false ? null : $r;
    }
    public function buscarPorSku(string $sku, ?int $ignorarId = null): ?array {
        $sql = 'SELECT * FROM produtos WHERE sku = :sku' . ($ignorarId ? ' AND id <> :id' : '');
        $s = $this->pdo->prepare($sql);
        $s->execute($ignorarId ? ['sku' => $sku, 'id' => $ignorarId] : ['sku' => $sku]);
        $r = $s->fetch();
        return $r === false ? null : $r;
    }
    /** @param array<string,mixed> $d */
    public function criar(array $d): int {
        $s = $this->pdo->prepare('INSERT INTO produtos
            (nome, sku, categoria, tamanho, cor, preco, quantidade_estoque, estoque_minimo)
            VALUES (:nome,:sku,:categoria,:tamanho,:cor,:preco,:quantidade_estoque,:estoque_minimo)');
        $s->execute($d);
        return (int) $this->pdo->lastInsertId();
    }
    /** @param array<string,mixed> $d */
    public function atualizar(int $id, array $d): void {
        $d['id'] = $id;
        $s = $this->pdo->prepare('UPDATE produtos SET nome=:nome, sku=:sku, categoria=:categoria,
            tamanho=:tamanho, cor=:cor, preco=:preco, quantidade_estoque=:quantidade_estoque,
            estoque_minimo=:estoque_minimo WHERE id=:id');
        $s->execute($d);
    }
    public function excluir(int $id): void {
        $s = $this->pdo->prepare('DELETE FROM produtos WHERE id = :id');
        $s->execute(['id' => $id]);
    }
    public function ajustarEstoque(int $id, int $delta): void {
        $s = $this->pdo->prepare(
            'UPDATE produtos SET quantidade_estoque = CAST(quantidade_estoque AS SIGNED) + CAST(:delta AS SIGNED) WHERE id = :id');
        $s->bindValue('delta', $delta, \PDO::PARAM_INT);
        $s->bindValue('id', $id, \PDO::PARAM_INT);
        $s->execute();
    }
    /** @return array<string,mixed> */
    public function resumo(): array {
        $r = $this->pdo->query('SELECT COUNT(*) AS total_produtos,
            COALESCE(SUM(quantidade_estoque),0) AS total_pecas,
            COALESCE(SUM(preco * quantidade_estoque),0) AS valor_estoque,
            COALESCE(SUM(CASE WHEN quantidade_estoque <= estoque_minimo THEN 1 ELSE 0 END),0) AS baixo_estoque
            FROM produtos')->fetch();
        return [
            'total_produtos' => (int)$r['total_produtos'],
            'total_pecas' => (int)$r['total_pecas'],
            'valor_estoque' => round((float)$r['valor_estoque'], 2),
            'baixo_estoque' => (int)$r['baixo_estoque'],
        ];
    }
}
