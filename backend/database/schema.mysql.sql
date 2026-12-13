-- Banco do Controle de Estoque — Loja de Roupas (MySQL 8.4)
-- Substitui moradores/unidades do sistema-base por produtos/movimentacoes (1:N).
CREATE TABLE IF NOT EXISTS produtos (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome               VARCHAR(120) NOT NULL,
    sku                VARCHAR(30)  NOT NULL,
    categoria          VARCHAR(40)  NOT NULL,
    tamanho            VARCHAR(10)  NOT NULL,
    cor                VARCHAR(40)  NOT NULL,
    preco              DECIMAL(10,2) NOT NULL,
    quantidade_estoque INT NOT NULL DEFAULT 0,
    estoque_minimo     INT NOT NULL DEFAULT 0,
    criado_em          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_produtos_sku (sku),
    KEY idx_produtos_nome (nome),
    KEY idx_produtos_categoria (categoria),
    CONSTRAINT chk_produtos_preco CHECK (preco > 0),
    CONSTRAINT chk_produtos_qtd CHECK (quantidade_estoque >= 0),
    CONSTRAINT chk_produtos_min CHECK (estoque_minimo >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS movimentacoes (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    produto_id  INT UNSIGNED NOT NULL,
    tipo        ENUM('entrada','saida') NOT NULL,
    quantidade  INT NOT NULL,
    motivo      VARCHAR(120) NOT NULL,
    criado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_mov_produto (produto_id),
    CONSTRAINT fk_mov_produto FOREIGN KEY (produto_id)
        REFERENCES produtos (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_mov_qtd CHECK (quantidade > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
