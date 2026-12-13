<?php
declare(strict_types=1);
namespace App\Domain;

/**
 * Validador da ferramenta nova (não existe no sistema-base):
 * Calculadora de Precificação e Promoção da loja.
 */
final class PrecificacaoValidator {
    /** @param array<string,mixed> $entrada */
    public function validar(array $entrada): ValidationResult {
        $erros = [];
        $custo = $this->numero($entrada['custo'] ?? null);
        $margem = $this->numero($entrada['margem_percentual'] ?? null);
        $desconto = $this->numero($entrada['desconto_percentual'] ?? 0);
        $qtd = filter_var($entrada['quantidade'] ?? 1, FILTER_VALIDATE_INT);

        if ($custo === null || $custo <= 0 || $custo > 999999.99)
            $erros['custo'] = 'Informe o custo da peça, maior que zero.';
        if ($margem === null || $margem < 0 || $margem > 1000)
            $erros['margem_percentual'] = 'Margem deve ficar entre 0% e 1000%.';
        if ($desconto === null || $desconto < 0 || $desconto > 90)
            $erros['desconto_percentual'] = 'Desconto deve ficar entre 0% e 90%.';
        if ($qtd === false || $qtd < 1 || $qtd > 100000)
            $erros['quantidade'] = 'Quantidade deve ser um inteiro a partir de 1.';

        return new ValidationResult($erros, [
            'custo' => $custo ?? 0.0,
            'margem_percentual' => $margem ?? 0.0,
            'desconto_percentual' => $desconto ?? 0.0,
            'quantidade' => $qtd === false ? 1 : $qtd,
        ]);
    }
    private function numero(mixed $v): ?float {
        if (is_int($v) || is_float($v)) return is_finite((float)$v) ? (float)$v : null;
        if (is_string($v) && trim($v) !== '') {
            $n = (float) str_replace(',', '.', trim($v));
            return is_finite($n) ? $n : null;
        }
        return null;
    }
}
