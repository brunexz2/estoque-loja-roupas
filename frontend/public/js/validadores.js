import { CATEGORIAS, TAMANHOS } from './config.js';

/** Validadores do navegador — espelham os validadores PHP da API. */
export function validarProduto(d) {
  const erros = {};
  if (!d.nome || d.nome.trim().length < 3 || d.nome.trim().length > 120)
    erros.nome = 'Informe um nome com 3 a 120 caracteres.';
  if (!/^[A-Z0-9][A-Z0-9-]{2,29}$/.test((d.sku ?? '').trim().toUpperCase()))
    erros.sku = 'SKU deve ter 3 a 30 caracteres: letras, números e hífen (ex.: CAM-PRETA-M).';
  if (!CATEGORIAS.includes(d.categoria)) erros.categoria = 'Selecione uma categoria válida.';
  if (!TAMANHOS.includes(d.tamanho)) erros.tamanho = 'Selecione um tamanho válido.';
  if (!/^[\p{L} ]{2,40}$/u.test((d.cor ?? '').trim()))
    erros.cor = 'Informe a cor usando apenas letras.';
  if (!(Number(d.preco) > 0)) erros.preco = 'Informe um preço maior que zero.';
  if (!Number.isInteger(Number(d.quantidade_estoque)) || Number(d.quantidade_estoque) < 0)
    erros.quantidade_estoque = 'Quantidade deve ser um inteiro a partir de 0.';
  if (!Number.isInteger(Number(d.estoque_minimo)) || Number(d.estoque_minimo) < 0)
    erros.estoque_minimo = 'Estoque mínimo deve ser um inteiro a partir de 0.';
  return erros;
}

export function validarMovimentacao(d) {
  const erros = {};
  if (!(Number(d.produto_id) > 0)) erros.produto_id = 'Selecione o produto da movimentação.';
  if (!['entrada', 'saida'].includes(d.tipo)) erros.tipo = 'Tipo deve ser entrada ou saída.';
  if (!Number.isInteger(Number(d.quantidade)) || Number(d.quantidade) < 1)
    erros.quantidade = 'Quantidade deve ser um inteiro a partir de 1.';
  if (!d.motivo || d.motivo.trim().length < 3)
    erros.motivo = 'Informe o motivo (ex.: compra do fornecedor, venda, troca, avaria).';
  return erros;
}

export function validarPrecificacao(d) {
  const erros = {};
  if (!(Number(d.custo) > 0)) erros.custo = 'Informe o custo da peça, maior que zero.';
  if (!(Number(d.margem_percentual) >= 0 && Number(d.margem_percentual) <= 1000))
    erros.margem_percentual = 'Margem deve ficar entre 0% e 1000%.';
  if (!(Number(d.desconto_percentual) >= 0 && Number(d.desconto_percentual) <= 90))
    erros.desconto_percentual = 'Desconto deve ficar entre 0% e 90%.';
  if (!Number.isInteger(Number(d.quantidade)) || Number(d.quantidade) < 1)
    erros.quantidade = 'Quantidade deve ser um inteiro a partir de 1.';
  return erros;
}

export function mostrarErros(formulario, erros) {
  formulario.querySelectorAll('[data-erro]').forEach((el) => {
    el.textContent = erros[el.dataset.erro] ?? '';
  });
}
