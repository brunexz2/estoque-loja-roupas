<?php
declare(strict_types=1);
namespace App\Service;
use App\Domain\PrecificacaoValidator;
use App\Exception\HttpException;

/** Ferramenta nova: calcula preço de venda, promoção e lucro. Não grava no banco. */
final class PrecificacaoService {
    public function __construct(private PrecificacaoValidator $validador = new PrecificacaoValidator()) {}
    /** @param array<string,mixed> $entrada @return array<string,float|int> */
    public function calcular(array $entrada): array {
        $r = $this->validador->validar($entrada);
        if (!$r->valido())
            throw new HttpException(422, 'validation_error', 'Existem campos inválidos na requisição.', $r->erros);
        $d = $r->dados;
        $precoVenda = round($d['custo'] * (1 + $d['margem_percentual'] / 100), 2);
        $precoPromocao = round($precoVenda * (1 - $d['desconto_percentual'] / 100), 2);
        $lucroUnitario = round($precoPromocao - $d['custo'], 2);
        return [
            'custo' => round($d['custo'], 2),
            'preco_venda' => $precoVenda,
            'preco_promocao' => $precoPromocao,
            'lucro_unitario' => $lucroUnitario,
            'quantidade' => $d['quantidade'],
            'lucro_total' => round($lucroUnitario * $d['quantidade'], 2),
            'receita_total' => round($precoPromocao * $d['quantidade'], 2),
            'abaixo_do_custo' => $lucroUnitario < 0 ? 1 : 0,
        ];
    }
}
