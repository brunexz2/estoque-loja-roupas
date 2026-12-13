<?php
declare(strict_types=1);
namespace App\Domain;

/**
 * Validador de produtos da loja de roupas.
 * Substitui o validador de moradores (CPF/RG) do sistema-base.
 */
final class ProdutoValidator {
    public const CATEGORIAS = ['Camisetas','Camisas','Calças','Bermudas','Vestidos',
        'Saias','Blusas','Jaquetas','Calçados','Acessórios'];
    public const TAMANHOS = ['PP','P','M','G','GG','XG','Único'];

    /** @param array<string,mixed> $entrada */
    public function validar(array $entrada): ValidationResult {
        $erros = [];
        $nome = trim((string)($entrada['nome'] ?? ''));
        $sku = strtoupper(trim((string)($entrada['sku'] ?? '')));
        $categoria = trim((string)($entrada['categoria'] ?? ''));
        $tamanho = trim((string)($entrada['tamanho'] ?? ''));
        $cor = trim((string)($entrada['cor'] ?? ''));
        $precoBruto = $entrada['preco'] ?? null;
        $qtdBruta = $entrada['quantidade_estoque'] ?? null;
        $minBruto = $entrada['estoque_minimo'] ?? 0;

        if (mb_strlen($nome) < 3 || mb_strlen($nome) > 120)
            $erros['nome'] = 'Informe um nome com 3 a 120 caracteres.';
        if (!preg_match('/^[A-Z0-9][A-Z0-9-]{2,29}$/', $sku))
            $erros['sku'] = 'SKU deve ter 3 a 30 caracteres: letras, números e hífen (ex.: CAM-PRETA-M).';
        if (!in_array($categoria, self::CATEGORIAS, true))
            $erros['categoria'] = 'Selecione uma categoria válida.';
        if (!in_array($tamanho, self::TAMANHOS, true))
            $erros['tamanho'] = 'Selecione um tamanho válido (PP, P, M, G, GG, XG ou Único).';
        if (mb_strlen($cor) < 2 || mb_strlen($cor) > 40 || !preg_match('/^[\p{L} ]+$/u', $cor))
            $erros['cor'] = 'Informe a cor usando apenas letras (2 a 40 caracteres).';

        // Aceita 149.90, "149.90" e "149,90"
        $preco = null;
        if (is_int($precoBruto) || is_float($precoBruto)) $preco = (float)$precoBruto;
        elseif (is_string($precoBruto) && trim($precoBruto) !== '')
            $preco = (float) str_replace(',', '.', trim($precoBruto));
        if ($preco === null || !is_finite($preco) || $preco <= 0 || $preco > 999999.99)
            $erros['preco'] = 'Informe um preço maior que zero.';
        else $preco = round($preco, 2);

        $qtd = filter_var($qtdBruta, FILTER_VALIDATE_INT);
        if ($qtd === false || $qtd < 0 || $qtd > 100000)
            $erros['quantidade_estoque'] = 'Quantidade deve ser um inteiro entre 0 e 100000.';
        $min = filter_var($minBruto, FILTER_VALIDATE_INT);
        if ($min === false || $min < 0 || $min > 10000)
            $erros['estoque_minimo'] = 'Estoque mínimo deve ser um inteiro entre 0 e 10000.';

        return new ValidationResult($erros, [
            'nome' => $nome, 'sku' => $sku, 'categoria' => $categoria,
            'tamanho' => $tamanho, 'cor' => $cor, 'preco' => $preco,
            'quantidade_estoque' => $qtd === false ? 0 : $qtd,
            'estoque_minimo' => $min === false ? 0 : $min,
        ]);
    }
}
