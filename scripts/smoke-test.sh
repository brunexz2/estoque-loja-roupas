#!/bin/sh
# Teste de fumaça com a stack no ar (docker compose up -d --build)
set -e
API="${API:-http://localhost:8081}"
echo "== health =="
curl -s "$API/health"; echo
echo "== cria produto =="
curl -s -X POST "$API/produtos" -H 'Content-Type: application/json' \
  -d '{"nome":"Camiseta básica algodão","sku":"CAM-PRETA-M","categoria":"Camisetas","tamanho":"M","cor":"Preto","preco":79.90,"quantidade_estoque":10,"estoque_minimo":3}'; echo
echo "== lista produtos =="
curl -s "$API/produtos?pagina=1&por_pagina=10"; echo
echo "== entrada de estoque =="
curl -s -X POST "$API/movimentacoes" -H 'Content-Type: application/json' \
  -d '{"produto_id":1,"tipo":"entrada","quantidade":5,"motivo":"Compra do fornecedor"}'; echo
echo "== ferramenta de precificação =="
curl -s -X POST "$API/ferramentas/precificacao" -H 'Content-Type: application/json' \
  -d '{"custo":40,"margem_percentual":100,"desconto_percentual":20,"quantidade":15}'; echo
echo "== resumo =="
curl -s "$API/resumo"; echo
