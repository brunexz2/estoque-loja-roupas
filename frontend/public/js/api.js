import { API_URL } from './config.js';

export class ErroApi extends Error {
  constructor(mensagem, campos = {}, status = 0) {
    super(mensagem);
    this.campos = campos;
    this.status = status;
  }
}

async function requisitar(caminho, opcoes = {}, fetchFn = fetch) {
  let resposta;
  try {
    resposta = await fetchFn(API_URL + caminho, {
      headers: { 'Content-Type': 'application/json' },
      ...opcoes,
    });
  } catch {
    throw new ErroApi('Não foi possível conectar ao servidor. Confira se o backend está no ar.');
  }
  if (resposta.status === 204) return null;
  const corpo = await resposta.json().catch(() => null);
  if (!resposta.ok) {
    const erro = corpo?.error ?? {};
    throw new ErroApi(erro.message ?? 'Erro inesperado.', erro.fields ?? {}, resposta.status);
  }
  return corpo;
}

export const api = {
  listarProdutos: ({ pagina = 1, porPagina = 10, busca = '', categoria = '', tamanho = '' } = {}) => {
    const q = new URLSearchParams({ pagina, por_pagina: porPagina });
    if (busca) q.set('busca', busca);
    if (categoria) q.set('categoria', categoria);
    if (tamanho) q.set('tamanho', tamanho);
    return requisitar(`/produtos?${q}`);
  },
  buscarProduto: (id) => requisitar(`/produtos/${id}`),
  criarProduto: (dados) => requisitar('/produtos', { method: 'POST', body: JSON.stringify(dados) }),
  atualizarProduto: (id, dados) => requisitar(`/produtos/${id}`, { method: 'PUT', body: JSON.stringify(dados) }),
  excluirProduto: (id) => requisitar(`/produtos/${id}`, { method: 'DELETE' }),
  listarMovimentacoes: ({ pagina = 1, porPagina = 10 } = {}) =>
    requisitar(`/movimentacoes?pagina=${pagina}&por_pagina=${porPagina}`),
  criarMovimentacao: (dados) => requisitar('/movimentacoes', { method: 'POST', body: JSON.stringify(dados) }),
  excluirMovimentacao: (id) => requisitar(`/movimentacoes/${id}`, { method: 'DELETE' }),
  resumo: () => requisitar('/resumo'),
  // Ferramenta nova: calculadora de precificação e promoção
  precificacao: (dados) => requisitar('/ferramentas/precificacao',
    { method: 'POST', body: JSON.stringify(dados) }),
};
