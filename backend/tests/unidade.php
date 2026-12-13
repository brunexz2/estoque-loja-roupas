<?php
declare(strict_types=1);
// Suíte de unidade sem PHPUnit: validadores + serviços com SQLite em memória.
require_once __DIR__ . '/../src/autoload.php';
use App\Domain\MovimentacaoValidator;
use App\Domain\PrecificacaoValidator;
use App\Domain\ProdutoValidator;
use App\Exception\HttpException;
use App\Repository\PdoMovimentacaoRepository;
use App\Repository\PdoProdutoRepository;
use App\Service\MovimentacaoService;
use App\Service\PrecificacaoService;
use App\Service\ProdutoService;

$falhas = 0; $total = 0;
function ok(bool $cond, string $nome): void {
    global $falhas, $total; $total++;
    if (!$cond) { $falhas++; echo "FALHOU: $nome\n"; }
}
function esperaErro(callable $fn, int $status, string $nome): void {
    try { $fn(); ok(false, $nome . ' (não lançou erro)'); }
    catch (HttpException $e) { ok($e->status === $status, $nome); }
}

// Validador de produto
$v = new ProdutoValidator();
$valido = ['nome' => 'Camiseta básica', 'sku' => 'cam-preta-m', 'categoria' => 'Camisetas',
    'tamanho' => 'M', 'cor' => 'Preto', 'preco' => '79,90',
    'quantidade_estoque' => 10, 'estoque_minimo' => 3];
$r = $v->validar($valido);
ok($r->valido(), 'produto válido passa');
ok($r->dados['sku'] === 'CAM-PRETA-M', 'SKU normalizado para maiúsculas');
ok($r->dados['preco'] === 79.90, 'preço com vírgula convertido');
foreach ([
    ['sku' => 'x'], ['categoria' => 'Eletrônicos'], ['tamanho' => 'ZZ'],
    ['cor' => 'Preto123'], ['preco' => 0], ['quantidade_estoque' => -1],
] as $invalido) {
    ok(!$v->validar(array_merge($valido, $invalido))->valido(),
        'produto inválido rejeitado: ' . array_key_first($invalido));
}

// Validador de movimentação
$mv = new MovimentacaoValidator();
ok($mv->validar(['produto_id' => 1, 'tipo' => 'entrada', 'quantidade' => 5, 'motivo' => 'Compra'])->valido(),
    'movimentação válida passa');
ok(!$mv->validar(['produto_id' => 0, 'tipo' => 'troca', 'quantidade' => 0, 'motivo' => ''])->valido(),
    'movimentação inválida rejeitada');

// Ferramenta de precificação
$preco = (new PrecificacaoService())->calcular(
    ['custo' => 60, 'margem_percentual' => 100, 'desconto_percentual' => 25, 'quantidade' => 10]);
ok($preco['preco_venda'] === 120.00, 'precificação: preço de venda');
ok($preco['preco_promocao'] === 90.00, 'precificação: preço promocional');
ok($preco['lucro_unitario'] === 30.00 && $preco['lucro_total'] === 300.00, 'precificação: lucro');
ok(!(new PrecificacaoValidator())->validar(['custo' => -1, 'margem_percentual' => 50])->valido(),
    'precificação inválida rejeitada');

// Serviços com SQLite em memória
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('PRAGMA foreign_keys = ON');
$sql = (string) file_get_contents(__DIR__ . '/../database/schema.sql');
$linhas = array_filter(explode("\n", $sql), fn($l) => !str_starts_with(trim($l), '--'));
foreach (array_filter(array_map('trim', explode(';', implode("\n", $linhas)))) as $c) $pdo->exec($c);

$produtosRepo = new PdoProdutoRepository($pdo);
$movRepo = new PdoMovimentacaoRepository($pdo);
$produtos = new ProdutoService($produtosRepo, $movRepo);
$movimentacoes = new MovimentacaoService($pdo, $movRepo, $produtosRepo, $produtos);

$p = $produtos->criar($valido);
ok($p['quantidade_estoque'] === 10 && $p['baixo_estoque'] === false, 'produto criado com estoque');
esperaErro(fn() => $produtos->criar($valido), 409, 'SKU duplicado retorna 409');

$m = $movimentacoes->criar(['produto_id' => $p['id'], 'tipo' => 'saida',
    'quantidade' => 4, 'motivo' => 'Venda no balcão']);
ok($produtos->buscar($p['id'])['quantidade_estoque'] === 6, 'saída baixa o estoque');
esperaErro(fn() => $movimentacoes->criar(['produto_id' => $p['id'], 'tipo' => 'saida',
    'quantidade' => 99, 'motivo' => 'Venda']), 409, 'saída maior que o estoque retorna 409');
esperaErro(fn() => $produtos->excluir($p['id']), 409, 'excluir produto com movimentação retorna 409');

$movimentacoes->excluir($m['id']);
ok($produtos->buscar($p['id'])['quantidade_estoque'] === 10, 'estorno devolve o estoque');

$resumo = $produtos->resumo();
ok($resumo['total_pecas'] === 10 && $resumo['valor_estoque'] === 799.00, 'resumo do estoque');

echo $falhas === 0 ? "OK: $total casos passaram.\n" : "$falhas de $total casos falharam.\n";
exit($falhas === 0 ? 0 : 1);
