import { api, ErroApi } from './api.js';
import { CATEGORIAS, TAMANHOS } from './config.js';
import { validarProduto, validarMovimentacao, validarPrecificacao, mostrarErros } from './validadores.js';

const $ = (id) => document.getElementById(id);
const moeda = (v) => Number(v).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
const escapar = (t) => String(t ?? '').replace(/[&<>"']/g,
  (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

let paginaProdutos = 1;
let paginaMovimentacoes = 1;
const POR_PAGINA = 10;

function mensagem(texto, tipo = 'sucesso') {
  const el = $('mensagem');
  el.textContent = texto;
  el.className = 'mensagem ' + (tipo === 'sucesso' ? 'sucesso' : 'erro-msg');
  clearTimeout(mensagem._t);
  mensagem._t = setTimeout(() => { el.className = 'mensagem'; }, 5000);
}

function preencherSelect(el, valores, placeholder = null) {
  el.innerHTML = (placeholder ? `<option value="">${placeholder}</option>` : '') +
    valores.map((v) => `<option value="${escapar(v)}">${escapar(v)}</option>`).join('');
}

// ---------- Resumo ----------
async function carregarResumo() {
  try {
    const { data } = await api.resumo();
    $('resumo').innerHTML = [
      [data.total_produtos, 'produtos'],
      [data.total_pecas, 'peças'],
      [moeda(data.valor_estoque), 'em estoque'],
      [data.baixo_estoque, 'em alerta'],
    ].map(([v, r]) => `<div class="indicador"><strong>${escapar(v)}</strong><span>${r}</span></div>`).join('');
  } catch { /* resumo é opcional se a API estiver fora */ }
}

// ---------- Produtos ----------
async function carregarProdutos() {
  const resposta = await api.listarProdutos({
    pagina: paginaProdutos, porPagina: POR_PAGINA,
    busca: $('filtro-busca').value.trim(),
    categoria: $('filtro-categoria').value,
    tamanho: $('filtro-tamanho').value,
  });
  const { data, meta } = resposta;
  $('total-produtos').textContent = `Total: ${meta.total} produto(s)`;
  $('lista-produtos').innerHTML = data.length ? data.map((p) => `
    <tr class="${p.baixo_estoque ? 'baixo' : ''}">
      <td><strong>${escapar(p.nome)}</strong></td>
      <td>${escapar(p.sku)}</td><td>${escapar(p.categoria)}</td>
      <td>${escapar(p.tamanho)}</td><td>${escapar(p.cor)}</td>
      <td>${moeda(p.preco)}</td>
      <td>${p.quantidade_estoque}${p.baixo_estoque ? '<span class="selo alerta">baixo</span>' : ''}</td>
      <td>
        <button class="botao pequeno" data-editar="${p.id}">Editar</button>
        <button class="botao pequeno excluir" data-excluir-produto="${p.id}">Excluir</button>
      </td>
    </tr>`).join('')
    : '<tr><td colspan="8">Nenhum produto encontrado. Cadastre o primeiro no formulário acima.</td></tr>';
  renderizarPaginacao($('paginacao-produtos'), meta, (p) => { paginaProdutos = p; carregarProdutos(); });
  await carregarSelectProdutos();
}

async function carregarSelectProdutos() {
  const { data } = await api.listarProdutos({ pagina: 1, porPagina: 100 });
  const atual = $('mov-produto').value;
  $('mov-produto').innerHTML = data.length
    ? data.map((p) => `<option value="${p.id}">${escapar(p.nome)} (${escapar(p.sku)} · ${escapar(p.tamanho)} · estoque: ${p.quantidade_estoque})</option>`).join('')
    : '<option value="">Cadastre um produto primeiro</option>';
  if (atual) $('mov-produto').value = atual;
}

function dadosFormularioProduto() {
  return {
    nome: $('produto-nome').value.trim(),
    sku: $('produto-sku').value.trim().toUpperCase(),
    categoria: $('produto-categoria').value,
    tamanho: $('produto-tamanho').value,
    cor: $('produto-cor').value.trim(),
    preco: Number($('produto-preco').value),
    quantidade_estoque: Number($('produto-quantidade').value),
    estoque_minimo: Number($('produto-minimo').value),
  };
}

function limparFormularioProduto() {
  $('form-produto').reset();
  $('produto-id').value = '';
  $('produto-quantidade').value = 0;
  $('produto-minimo').value = 5;
  $('titulo-form-produto').textContent = 'Novo produto';
  $('botao-salvar-produto').textContent = 'Cadastrar produto';
  $('botao-cancelar-produto').hidden = true;
  mostrarErros($('form-produto'), {});
}

$('form-produto').addEventListener('submit', async (e) => {
  e.preventDefault();
  const dados = dadosFormularioProduto();
  const erros = validarProduto(dados);
  mostrarErros(e.target, erros);
  if (Object.keys(erros).length) return;
  try {
    const id = $('produto-id').value;
    if (id) { await api.atualizarProduto(id, dados); mensagem('Produto atualizado com sucesso.'); }
    else { await api.criarProduto(dados); mensagem('Produto cadastrado com sucesso.'); }
    limparFormularioProduto();
    await Promise.all([carregarProdutos(), carregarResumo()]);
  } catch (erro) { tratarErro(erro, e.target); }
});

$('botao-cancelar-produto').addEventListener('click', limparFormularioProduto);

$('lista-produtos').addEventListener('click', async (e) => {
  const editar = e.target.closest('[data-editar]');
  const excluir = e.target.closest('[data-excluir-produto]');
  try {
    if (editar) {
      const { data: produto } = await api.buscarProduto(editar.dataset.editar);
      $('produto-id').value = produto.id;
      $('produto-nome').value = produto.nome;
      $('produto-sku').value = produto.sku;
      $('produto-categoria').value = produto.categoria;
      $('produto-tamanho').value = produto.tamanho;
      $('produto-cor').value = produto.cor;
      $('produto-preco').value = produto.preco;
      $('produto-quantidade').value = produto.quantidade_estoque;
      $('produto-minimo').value = produto.estoque_minimo;
      $('titulo-form-produto').textContent = 'Editar produto';
      $('botao-salvar-produto').textContent = 'Salvar alterações';
      $('botao-cancelar-produto').hidden = false;
      $('form-produto').scrollIntoView({ behavior: 'smooth' });
    }
    if (excluir && confirm('Excluir este produto?')) {
      await api.excluirProduto(excluir.dataset.excluirProduto);
      mensagem('Produto excluído.');
      await Promise.all([carregarProdutos(), carregarResumo()]);
    }
  } catch (erro) { tratarErro(erro); }
});

let buscaTimer;
$('filtro-busca').addEventListener('input', () => {
  clearTimeout(buscaTimer);
  buscaTimer = setTimeout(() => { paginaProdutos = 1; carregarProdutos().catch(tratarErro); }, 300);
});
$('filtro-categoria').addEventListener('change', () => { paginaProdutos = 1; carregarProdutos().catch(tratarErro); });
$('filtro-tamanho').addEventListener('change', () => { paginaProdutos = 1; carregarProdutos().catch(tratarErro); });

// ---------- Movimentações ----------
async function carregarMovimentacoes() {
  const { data, meta } = await api.listarMovimentacoes({ pagina: paginaMovimentacoes, porPagina: POR_PAGINA });
  $('total-movimentacoes').textContent = `Total: ${meta.total} movimentação(ões)`;
  $('lista-movimentacoes').innerHTML = data.length ? data.map((m) => `
    <tr>
      <td>${escapar((m.criado_em ?? '').slice(0, 16).replace('T', ' '))}</td>
      <td><strong>${escapar(m.nome_produto)}</strong><br><small>${escapar(m.sku_produto)}</small></td>
      <td><span class="selo ${m.tipo}">${m.tipo === 'entrada' ? 'Entrada' : 'Saída'}</span></td>
      <td>${m.tipo === 'entrada' ? '+' : '−'}${m.quantidade}</td>
      <td>${escapar(m.motivo)}</td>
      <td><button class="botao pequeno excluir" data-excluir-mov="${m.id}">Estornar</button></td>
    </tr>`).join('')
    : '<tr><td colspan="6">Nenhuma movimentação registrada ainda.</td></tr>';
  renderizarPaginacao($('paginacao-movimentacoes'), meta,
    (p) => { paginaMovimentacoes = p; carregarMovimentacoes(); });
}

$('form-movimentacao').addEventListener('submit', async (e) => {
  e.preventDefault();
  const dados = {
    produto_id: Number($('mov-produto').value),
    tipo: $('mov-tipo').value,
    quantidade: Number($('mov-quantidade').value),
    motivo: $('mov-motivo').value.trim(),
  };
  const erros = validarMovimentacao(dados);
  mostrarErros(e.target, erros);
  if (Object.keys(erros).length) return;
  try {
    await api.criarMovimentacao(dados);
    mensagem(dados.tipo === 'entrada' ? 'Entrada registrada: estoque atualizado.' : 'Saída registrada: estoque atualizado.');
    $('mov-motivo').value = '';
    await Promise.all([carregarMovimentacoes(), carregarProdutos(), carregarResumo()]);
  } catch (erro) { tratarErro(erro, e.target); }
});

$('lista-movimentacoes').addEventListener('click', async (e) => {
  const botao = e.target.closest('[data-excluir-mov]');
  if (!botao || !confirm('Estornar esta movimentação? O estoque volta ao valor anterior.')) return;
  try {
    await api.excluirMovimentacao(botao.dataset.excluirMov);
    mensagem('Movimentação estornada.');
    await Promise.all([carregarMovimentacoes(), carregarProdutos(), carregarResumo()]);
  } catch (erro) { tratarErro(erro); }
});

// ---------- Ferramenta nova: Precificação ----------
$('form-precificacao').addEventListener('submit', async (e) => {
  e.preventDefault();
  const dados = {
    custo: Number($('preco-custo').value),
    margem_percentual: Number($('preco-margem').value),
    desconto_percentual: Number($('preco-desconto').value),
    quantidade: Number($('preco-quantidade').value),
  };
  const erros = validarPrecificacao(dados);
  mostrarErros(e.target, erros);
  if (Object.keys(erros).length) return;
  try {
    const { data } = await api.precificacao(dados);
    $('resultado-precificacao').innerHTML = `
      <div class="linha"><span>Preço de venda sugerido</span><strong>${moeda(data.preco_venda)}</strong></div>
      <div class="linha"><span>Preço na promoção</span><strong>${moeda(data.preco_promocao)}</strong></div>
      <div class="linha"><span>Lucro por peça</span><strong>${moeda(data.lucro_unitario)}</strong></div>
      <div class="linha"><span>Receita com ${data.quantidade} peça(s)</span><strong>${moeda(data.receita_total)}</strong></div>
      <div class="linha"><span>Lucro total</span><strong>${moeda(data.lucro_total)}</strong></div>
      ${data.abaixo_do_custo ? '<p class="aviso">Atenção: com esse desconto, a peça sai abaixo do custo.</p>' : ''}`;
  } catch (erro) { tratarErro(erro, e.target); }
});

// ---------- Paginação e abas ----------
function renderizarPaginacao(el, meta, aoMudar) {
  el.innerHTML = `
    <span class="info">Página ${meta.pagina} de ${meta.total_paginas} · ${meta.total} registro(s)</span>
    <button class="botao pequeno" data-pagina="${meta.pagina - 1}" ${meta.tem_anterior ? '' : 'disabled'}>Anterior</button>
    <button class="botao pequeno" data-pagina="${meta.pagina + 1}" ${meta.tem_proxima ? '' : 'disabled'}>Próxima</button>`;
  el.querySelectorAll('[data-pagina]').forEach((b) =>
    b.addEventListener('click', () => aoMudar(Number(b.dataset.pagina))));
}

document.querySelectorAll('.aba').forEach((aba) => {
  aba.addEventListener('click', () => {
    document.querySelectorAll('.aba').forEach((a) => a.classList.toggle('ativa', a === aba));
    ['produtos', 'movimentacoes', 'precificacao'].forEach((nome) => {
      $('painel-' + nome).hidden = nome !== aba.dataset.aba;
    });
    if (aba.dataset.aba === 'movimentacoes') carregarMovimentacoes().catch(tratarErro);
  });
});

function tratarErro(erro, formulario = null) {
  if (erro instanceof ErroApi) {
    if (formulario && Object.keys(erro.campos).length) mostrarErros(formulario, erro.campos);
    mensagem(erro.message, 'erro');
  } else {
    mensagem('Erro inesperado. Tente novamente.', 'erro');
  }
}

// ---------- Início ----------
preencherSelect($('produto-categoria'), CATEGORIAS);
preencherSelect($('produto-tamanho'), TAMANHOS);
preencherSelect($('filtro-categoria'), CATEGORIAS, 'Todas as categorias');
preencherSelect($('filtro-tamanho'), TAMANHOS, 'Todos os tamanhos');
Promise.all([carregarProdutos(), carregarResumo()]).catch(tratarErro);
