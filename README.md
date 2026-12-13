# Controle de Estoque — Loja de Roupas

Sistema web de **controle de estoque de uma loja de roupas**, construído usando como
base a arquitetura do [gestao-condominio](https://github.com/nathanesantana/gestao-condominio)
(mesma stack sem frameworks: **PHP 8.3 + MariaDB 11 (compatível com MySQL) + HTML/CSS/JavaScript puro + Docker**,
camadas Router → Controller → Service → Repository → PDO, paginação, validação dupla
navegador + API e testes automatizados), mas com domínio, cores, estilos, validadores
e banco de dados próprios — e uma **ferramenta nova** que não existe no sistema-base.

## O que mudou em relação ao sistema-base

| Aspecto | Sistema-base (condomínio) | Este sistema (loja de roupas) |
| --- | --- | --- |
| Entidades | Moradores e Unidades (1:N) | **Produtos** e **Movimentações de estoque** (1:N) |
| Cores | Laranja/terracota e creme | **Bordô + dourado + creme**, título em fonte serifada |
| Validadores | CPF, RG, bloco/apartamento, andar | **SKU, categoria, tamanho (PP–XG), cor, preço, estoque mínimo**, tipo de movimentação |
| Banco | `moradores`, `unidades` | `produtos`, `movimentacoes` (FK com `ON DELETE RESTRICT`) |
| Extras | — | Busca e filtros, alerta de estoque baixo, resumo no topo |
| **Ferramenta nova** | — | **Calculadora de precificação e promoção** |

## Funcionalidades

### Produtos (CRUD completo)
Nome, SKU único, categoria (Camisetas, Camisas, Calças, Bermudas, Vestidos, Saias,
Blusas, Jaquetas, Calçados, Acessórios), tamanho (PP, P, M, G, GG, XG, Único), cor,
preço de venda, quantidade em estoque e estoque mínimo. Inclui busca por nome/SKU/cor,
filtros por categoria e tamanho, paginação e **alerta visual de estoque baixo**
(quantidade ≤ estoque mínimo).

### Movimentações (formulário de entrada/saída)
Registra **entrada** (compra, devolução) e **saída** (venda, troca, avaria) de peças.
A movimentação **ajusta o estoque automaticamente**, dentro de uma transação:
saída maior que o estoque atual é bloqueada (409), excluir uma movimentação
**estorna** o efeito no estoque, e produto com movimentações não pode ser excluído.

### Ferramenta nova: Calculadora de precificação e promoção
Formulário que **não existe no sistema-base**: informe custo da peça, margem de lucro
(%), desconto da promoção (%) e quantidade. A API calcula preço de venda sugerido,
preço promocional, lucro por peça, receita e lucro total — e avisa quando o desconto
faz a peça sair **abaixo do custo**.

## Como executar

Pré-requisitos: **Docker** e **Docker Compose**. Não precisa criar `.env` nem tabelas:
o backend inicializa o banco automaticamente na primeira subida.

```bash
docker compose up -d --build
```

- Frontend: <http://localhost:8080>
- API: <http://localhost:8081>
- MariaDB/MySQL: `127.0.0.1:3307` (porta externa 3307 para não conflitar com MySQL local)

Para parar: `docker compose down` (mantém os dados) ou `docker compose down -v` (apaga o banco).

## API

| Método | Rota | Descrição | Sucesso |
| --- | --- | --- | --- |
| `GET` | `/health` | Verificação de saúde | 200 |
| `GET` | `/resumo` | Totais: produtos, peças, valor em estoque, itens em alerta | 200 |
| `GET` | `/produtos?pagina=1&por_pagina=10&busca=&categoria=&tamanho=` | Lista produtos | 200 |
| `GET` | `/produtos/{id}` | Busca um produto | 200 |
| `POST` | `/produtos` | Cadastra produto (409 se SKU repetido) | 201 |
| `PUT` | `/produtos/{id}` | Atualiza produto | 200 |
| `DELETE` | `/produtos/{id}` | Exclui (409 se tiver movimentações) | 204 |
| `GET` | `/movimentacoes?pagina=1&por_pagina=10` | Histórico de movimentações | 200 |
| `POST` | `/movimentacoes` | Registra entrada/saída e ajusta o estoque | 201 |
| `DELETE` | `/movimentacoes/{id}` | Estorna a movimentação | 204 |
| `POST` | `/ferramentas/precificacao` | **Ferramenta nova**: calcula preço e lucro | 200 |

Exemplos:

```bash
curl -X POST http://localhost:8081/produtos -H 'Content-Type: application/json' \
  -d '{"nome":"Camiseta básica algodão","sku":"CAM-PRETA-M","categoria":"Camisetas","tamanho":"M","cor":"Preto","preco":79.90,"quantidade_estoque":10,"estoque_minimo":3}'

curl -X POST http://localhost:8081/movimentacoes -H 'Content-Type: application/json' \
  -d '{"produto_id":1,"tipo":"saida","quantidade":2,"motivo":"Venda no balcão"}'

curl -X POST http://localhost:8081/ferramentas/precificacao -H 'Content-Type: application/json' \
  -d '{"custo":40,"margem_percentual":100,"desconto_percentual":20,"quantidade":15}'
```

Erros seguem o mesmo formato do sistema-base:
`{"error":{"code":"validation_error","message":"...","fields":{...}}}`
com códigos `validation_error` (422), `sku_conflict` (409), `estoque_insuficiente` (409),
`integrity_conflict` (409), `not_found` (404), `route_not_found` (404),
`method_not_allowed` (405), `invalid_json` (400) e `unsupported_media_type` (415).

## Banco de dados

```
produtos (1) ─────────────< (N) movimentacoes
  id (PK)                     id (PK)
  nome                        produto_id (FK -> produtos.id, ON DELETE RESTRICT)
  sku (UNIQUE)                tipo (entrada | saida)
  categoria                   quantidade (CHECK > 0)
  tamanho                     motivo
  cor                         criado_em
  preco (CHECK > 0)
  quantidade_estoque (CHECK >= 0)
  estoque_minimo (CHECK >= 0)
  criado_em / atualizado_em
```

DDL em `backend/database/schema.mysql.sql` (MariaDB/MySQL) e `backend/database/schema.sql`
(SQLite, para testes). Acesso só com PDO e prepared statements.

## Estrutura

```
.
├── docker-compose.yml          # mysql, backend, frontend + perfil de testes
├── backend/
│   ├── Dockerfile              # php:8.3-apache + pdo_mysql + mod_rewrite
│   ├── bin/init-db.php         # cria as tabelas na subida
│   ├── database/               # schema.mysql.sql e schema.sql (SQLite)
│   ├── public/index.php        # front controller
│   ├── src/
│   │   ├── Domain/             # ProdutoValidator, MovimentacaoValidator, PrecificacaoValidator
│   │   ├── Repository/         # PdoProdutoRepository, PdoMovimentacaoRepository
│   │   ├── Service/            # ProdutoService, MovimentacaoService, PrecificacaoService
│   │   ├── Controller/         # Produto, Movimentacao, Precificacao
│   │   └── Http/               # Request, Response, Router, Cors
│   └── tests/unidade.php       # validadores + serviços (SQLite em memória)
├── frontend/
│   ├── public/
│   │   ├── index.html          # abas Produtos / Movimentações / Precificação
│   │   ├── css/style.css       # identidade bordô + dourado + creme
│   │   └── js/                 # config, api, validadores, app (ES Modules)
│   └── tests/rodar.js          # testes dos validadores em Node puro
└── scripts/smoke-test.sh       # teste de fumaça com curl
```

## Testando

```bash
docker compose --profile testes run --rm unidade   # backend: validadores + serviços
node frontend/tests/rodar.js                       # frontend: validadores
./scripts/smoke-test.sh                            # com a stack no ar
```
