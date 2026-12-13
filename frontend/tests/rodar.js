// Suíte do frontend em Node puro: valida os validadores do navegador.
// Rode com: node frontend/tests/rodar.js
import { validarProduto, validarMovimentacao, validarPrecificacao }
  from '../public/js/validadores.js';

let falhas = 0, total = 0;
const ok = (cond, nome) => { total++; if (!cond) { falhas++; console.log('FALHOU:', nome); } };
const semErros = (e) => Object.keys(e).length === 0;

const produto = { nome: 'Vestido floral', sku: 'VES-FLORAL-P', categoria: 'Vestidos',
  tamanho: 'P', cor: 'Vermelho', preco: 189.9, quantidade_estoque: 8, estoque_minimo: 2 };
ok(semErros(validarProduto(produto)), 'produto válido passa');
ok(!semErros(validarProduto({ ...produto, sku: 'x' })), 'SKU inválido rejeitado');
ok(!semErros(validarProduto({ ...produto, tamanho: 'ZZ' })), 'tamanho inválido rejeitado');
ok(!semErros(validarProduto({ ...produto, preco: 0 })), 'preço zero rejeitado');
ok(!semErros(validarProduto({ ...produto, quantidade_estoque: -1 })), 'estoque negativo rejeitado');

ok(semErros(validarMovimentacao({ produto_id: 1, tipo: 'entrada', quantidade: 5, motivo: 'Compra' })),
  'movimentação válida passa');
ok(!semErros(validarMovimentacao({ produto_id: 0, tipo: 'troca', quantidade: 0, motivo: '' })),
  'movimentação inválida rejeitada');

ok(semErros(validarPrecificacao({ custo: 60, margem_percentual: 100, desconto_percentual: 25, quantidade: 10 })),
  'precificação válida passa');
ok(!semErros(validarPrecificacao({ custo: 0, margem_percentual: 100, desconto_percentual: 95, quantidade: 0 })),
  'precificação inválida rejeitada');

console.log(falhas === 0 ? `OK: ${total} casos passaram.` : `${falhas} de ${total} casos falharam.`);
process.exit(falhas === 0 ? 0 : 1);
