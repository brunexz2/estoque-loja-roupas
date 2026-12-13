<?php
declare(strict_types=1);
namespace App\Domain;

/** Validador do formulário de movimentação de estoque (entrada/saída). */
final class MovimentacaoValidator {
    public const TIPOS = ['entrada', 'saida'];
    /** @param array<string,mixed> $entrada */
    public function validar(array $entrada): ValidationResult {
        $erros = [];
        $produtoId = filter_var($entrada['produto_id'] ?? null, FILTER_VALIDATE_INT);
        if ($produtoId === false || $produtoId <= 0)
            $erros['produto_id'] = 'Selecione o produto da movimentação.';
        $tipo = strtolower(trim((string)($entrada['tipo'] ?? '')));
        if (!in_array($tipo, self::TIPOS, true))
            $erros['tipo'] = 'Tipo deve ser entrada ou saída.';
        $qtd = filter_var($entrada['quantidade'] ?? null, FILTER_VALIDATE_INT);
        if ($qtd === false || $qtd < 1 || $qtd > 100000)
            $erros['quantidade'] = 'Quantidade deve ser um inteiro entre 1 e 100000.';
        $motivo = trim((string)($entrada['motivo'] ?? ''));
        if (mb_strlen($motivo) < 3 || mb_strlen($motivo) > 120)
            $erros['motivo'] = 'Informe o motivo (ex.: compra do fornecedor, venda, troca, avaria).';
        return new ValidationResult($erros, [
            'produto_id' => $produtoId === false ? 0 : $produtoId,
            'tipo' => $tipo,
            'quantidade' => $qtd === false ? 0 : $qtd,
            'motivo' => $motivo,
        ]);
    }
}
