-- =====================================================================
--  BANCO DE DADOS: FICHÁRIO DE CLIENTES DE REVENDEDORA
--  (Eudora, Natura, Avon, O Boticário)
--  Compatível com: MySQL 5.7+ / MySQL 8 / MariaDB 10.2+
--  Como usar: importe este arquivo no phpMyAdmin (aba "Importar")
--             ou rode:  mysql -u root -p < banco_fichario_revendedora.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS fichario_revendedora
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE fichario_revendedora;

-- ---------------------------------------------------------------------
-- 1) USUARIOS  -> quem acessa o sistema PHP (login)
--    senha_hash: guarde SEMPRE o resultado de password_hash() do PHP,
--    nunca a senha pura.
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome          VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL,
  senha_hash    VARCHAR(255) NOT NULL,
  ativo         TINYINT(1)   NOT NULL DEFAULT 1,
  criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_email (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2) MARCAS  -> Natura, Avon, Eudora, O Boticário...
--    percentual_lucro: margem da revendedora (ex.: 30.00 = 30%).
--    Os valores do seed abaixo são EXEMPLO: ajuste para os reais.
-- ---------------------------------------------------------------------
CREATE TABLE marcas (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome              VARCHAR(60)  NOT NULL,
  percentual_lucro  DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  ativa             TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_marcas_nome (nome)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3) FORMAS_PAGAMENTO  -> Dinheiro, Pix, Cartão...
-- ---------------------------------------------------------------------
CREATE TABLE formas_pagamento (
  id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome   VARCHAR(40)  NOT NULL,
  ativa  TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_formas_nome (nome)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3A) BOLETOS_MARCAS -> contas a pagar referentes aos pedidos das marcas
-- ---------------------------------------------------------------------
CREATE TABLE boletos_marcas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  marca_id INT UNSIGNED NOT NULL,
  descricao VARCHAR(180) NOT NULL,
  valor DECIMAL(10,2) NOT NULL,
  data_vencimento DATE NOT NULL,
  status ENUM('pendente','pago') NOT NULL DEFAULT 'pendente',
  data_pagamento DATE NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_boletos_vencimento (data_vencimento,status),
  KEY idx_boletos_marca (marca_id),
  CONSTRAINT fk_boletos_marca FOREIGN KEY (marca_id)
    REFERENCES marcas (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT ck_boletos_valor CHECK (valor > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4) CLIENTES  -> a "ficha" de cada cliente
--    Não apague cliente que já tem venda: use ativo = 0 (exclusão lógica).
-- ---------------------------------------------------------------------
CREATE TABLE clientes (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome               VARCHAR(120) NOT NULL,
  telefone           VARCHAR(20)  NULL,
  whatsapp           VARCHAR(20)  NULL,
  email              VARCHAR(150) NULL,
  cep                VARCHAR(9)   NULL,
  endereco           VARCHAR(200) NULL,
  numero             VARCHAR(10)  NULL,
  complemento        VARCHAR(80)  NULL,
  bairro             VARCHAR(80)  NULL,
  cidade             VARCHAR(80)  NULL,
  uf                 CHAR(2)      NULL,
  data_nascimento    DATE         NULL,
  marcas_preferidas  VARCHAR(150) NULL,
  preferencias       TEXT         NULL,   -- pele, perfume, cabelo, tamanhos...
  observacoes        TEXT         NULL,
  ativo              TINYINT(1)   NOT NULL DEFAULT 1,
  criado_em          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                  ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_clientes_nome (nome),
  KEY idx_clientes_nascimento (data_nascimento)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5) PRODUTOS  -> catálogo opcional (agiliza o cadastro das vendas)
--    Se a revendedora preferir digitar o produto livre, o item da venda
--    aceita produto_id NULL + descricao.
-- ---------------------------------------------------------------------
CREATE TABLE produtos (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  marca_id      INT UNSIGNED NOT NULL,
  codigo        VARCHAR(30)  NULL,        -- código do catálogo da marca
  nome          VARCHAR(150) NOT NULL,
  preco_padrao  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  ativo         TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_produtos_nome (nome),
  CONSTRAINT fk_produtos_marca FOREIGN KEY (marca_id)
    REFERENCES marcas (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6) VENDAS  -> o "pedido" (cabeçalho): quem comprou e quando
--    O valor total NÃO é gravado aqui: é a soma dos itens (evita
--    divergência). Veja a view vw_vendas_total.
-- ---------------------------------------------------------------------
CREATE TABLE vendas (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cliente_id    INT UNSIGNED NOT NULL,
  data_venda    DATE         NOT NULL,
  ciclo         VARCHAR(30)  NULL,        -- ex.: "Ciclo 14", "Campanha 12/2026"
  data_vencimento DATE       NULL,        -- quando combinou de pagar
  observacao    VARCHAR(255) NULL,
  criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_vendas_cliente (cliente_id),
  KEY idx_vendas_data (data_venda),
  CONSTRAINT fk_vendas_cliente FOREIGN KEY (cliente_id)
    REFERENCES clientes (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7) VENDA_ITENS  -> cada produto dentro da venda
--    - percentual_lucro é uma "foto" do % da marca no dia da venda,
--      assim, se a margem mudar depois, o histórico não se altera.
--    - total e lucro são colunas calculadas pelo próprio banco.
-- ---------------------------------------------------------------------
CREATE TABLE venda_itens (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  venda_id         INT UNSIGNED NOT NULL,
  marca_id         INT UNSIGNED NOT NULL,
  produto_id       INT UNSIGNED NULL,
  descricao        VARCHAR(150) NOT NULL,       -- nome do produto na venda
  quantidade       INT UNSIGNED NOT NULL DEFAULT 1,
  valor_unitario   DECIMAL(10,2) NOT NULL,
  desconto         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  percentual_lucro DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
  total  DECIMAL(10,2) AS (quantidade * valor_unitario - desconto) STORED,
  lucro  DECIMAL(10,2) AS ((quantidade * valor_unitario - desconto)
                           * percentual_lucro / 100) STORED,
  PRIMARY KEY (id),
  KEY idx_itens_venda (venda_id),
  KEY idx_itens_marca (marca_id),
  CONSTRAINT fk_itens_venda   FOREIGN KEY (venda_id)
    REFERENCES vendas (id)   ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_itens_marca   FOREIGN KEY (marca_id)
    REFERENCES marcas (id)   ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_itens_produto FOREIGN KEY (produto_id)
    REFERENCES produtos (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8) PAGAMENTOS  -> cada vez que o cliente paga (total ou parcial)
--    venda_id é opcional: o cliente pode pagar "por conta" sem dizer
--    qual venda está quitando. O saldo é calculado por cliente.
-- ---------------------------------------------------------------------
CREATE TABLE pagamentos (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cliente_id         INT UNSIGNED NOT NULL,
  venda_id           INT UNSIGNED NULL,
  forma_pagamento_id INT UNSIGNED NULL,
  data_pagamento     DATE         NOT NULL,
  valor              DECIMAL(10,2) NOT NULL,
  observacao         VARCHAR(255) NULL,
  criado_em          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pag_cliente (cliente_id),
  KEY idx_pag_data (data_pagamento),
  CONSTRAINT fk_pag_cliente FOREIGN KEY (cliente_id)
    REFERENCES clientes (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pag_venda   FOREIGN KEY (venda_id)
    REFERENCES vendas (id)   ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_pag_forma   FOREIGN KEY (forma_pagamento_id)
    REFERENCES formas_pagamento (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT ck_pag_valor CHECK (valor > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9) ANOTACOES  -> histórico livre de cada cliente
-- ---------------------------------------------------------------------
CREATE TABLE anotacoes (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cliente_id  INT UNSIGNED NOT NULL,
  usuario_id  INT UNSIGNED NULL,
  texto       TEXT         NOT NULL,
  criado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_anot_cliente (cliente_id, criado_em),
  CONSTRAINT fk_anot_cliente FOREIGN KEY (cliente_id)
    REFERENCES clientes (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_anot_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 10) CONFIGURACOES_FINANCEIRAS -> preferências da regra de lucro
--     e distribuição do resultado da revenda.
-- ---------------------------------------------------------------------
CREATE TABLE configuracoes_financeiras (
  id                  TINYINT UNSIGNED NOT NULL,
  calculo_lucro       ENUM('marca') NOT NULL DEFAULT 'marca',
  retirada_tipo       ENUM('percent') NOT NULL DEFAULT 'percent',
  retirada_percentual DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  reserva_tipo        ENUM('custom') NOT NULL DEFAULT 'custom',
  reserva_valor       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  atualizado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                                  ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT ck_config_retirada CHECK (retirada_percentual BETWEEN 0 AND 100),
  CONSTRAINT ck_config_reserva CHECK (reserva_valor >= 0)
) ENGINE=InnoDB;

INSERT INTO configuracoes_financeiras
  (id, calculo_lucro, retirada_tipo, retirada_percentual, reserva_tipo, reserva_valor)
VALUES (1, 'marca', 'percent', 0.00, 'custom', 0.00);

-- ---------------------------------------------------------------------
-- 11) RETIRADAS -> retiradas efetivamente realizadas pela revendedora
-- ---------------------------------------------------------------------
CREATE TABLE retiradas (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id     INT UNSIGNED NULL,
  data_retirada  DATE NOT NULL,
  valor          DECIMAL(10,2) NOT NULL,
  observacao     VARCHAR(255) NULL,
  criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_retiradas_data (data_retirada),
  CONSTRAINT fk_retiradas_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT ck_retiradas_valor CHECK (valor > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 12) RESERVAS_MENSAIS -> reserva definida para cada mês (histórico)
--     Mês sem registro usa o padrão de configuracoes_financeiras.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reservas_mensais (
  mes           DATE NOT NULL,             -- sempre o dia 1 do mês (ex.: 2026-12-01)
  valor         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                         ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (mes),
  CONSTRAINT ck_reserva_mes_valor CHECK (valor >= 0)
) ENGINE=InnoDB;

-- =====================================================================
--  VIEWS (consultas prontas para usar no PHP como se fossem tabelas)
-- =====================================================================

-- Total de cada venda
CREATE OR REPLACE VIEW vw_vendas_total AS
SELECT v.id AS venda_id,
       v.cliente_id,
       v.data_venda,
       v.ciclo,
       COALESCE(SUM(i.total), 0) AS total_venda,
       COALESCE(SUM(i.lucro), 0) AS lucro_venda
FROM vendas v
LEFT JOIN venda_itens i ON i.venda_id = v.id
GROUP BY v.id, v.cliente_id, v.data_venda, v.ciclo;

-- Saldo de cada cliente (comprado - pago)
CREATE OR REPLACE VIEW vw_saldo_clientes AS
SELECT c.id AS cliente_id,
       c.nome,
       c.whatsapp,
       COALESCE(cp.total_comprado, 0) AS total_comprado,
       COALESCE(pg.total_pago, 0)     AS total_pago,
       COALESCE(cp.total_comprado, 0) - COALESCE(pg.total_pago, 0) AS saldo,
       cp.ultima_compra
FROM clientes c
LEFT JOIN (
    SELECT v.cliente_id,
           SUM(i.total)       AS total_comprado,
           MAX(v.data_venda)  AS ultima_compra
    FROM vendas v
    JOIN venda_itens i ON i.venda_id = v.id
    GROUP BY v.cliente_id
) cp ON cp.cliente_id = c.id
LEFT JOIN (
    SELECT cliente_id, SUM(valor) AS total_pago
    FROM pagamentos
    GROUP BY cliente_id
) pg ON pg.cliente_id = c.id;

-- =====================================================================
--  DADOS INICIAIS (seed)
-- =====================================================================
INSERT INTO marcas (nome, percentual_lucro) VALUES
  ('Natura',      30.00),   -- % de EXEMPLO: ajuste para o valor real
  ('Avon',        30.00),
  ('Eudora',      30.00),
  ('O Boticário', 30.00);

INSERT INTO formas_pagamento (nome) VALUES
  ('Dinheiro'),
  ('Pix'),
  ('Cartão de crédito'),
  ('Cartão de débito'),
  ('Fiado / a combinar');

-- =====================================================================
--  CONSULTAS ÚTEIS PARA O PHP (exemplos; use sempre PDO com prepared
--  statements, nunca concatene variáveis dentro do SQL)
-- =====================================================================
-- Quem está devendo:
--   SELECT * FROM vw_saldo_clientes WHERE saldo > 0 ORDER BY saldo DESC;
--
-- Aniversariantes do mês:
--   SELECT nome, data_nascimento FROM clientes
--   WHERE ativo = 1 AND MONTH(data_nascimento) = MONTH(CURDATE())
--   ORDER BY DAY(data_nascimento);
--
-- Todas as compras de um cliente:
--   SELECT v.data_venda, i.descricao, i.quantidade, i.valor_unitario, i.total
--   FROM vendas v JOIN venda_itens i ON i.venda_id = v.id
--   WHERE v.cliente_id = :cliente_id ORDER BY v.data_venda DESC;
--
-- Vendas por marca no mês:
--   SELECT m.nome, SUM(i.total) AS vendido, SUM(i.lucro) AS lucro
--   FROM venda_itens i
--   JOIN vendas v ON v.id = i.venda_id
--   JOIN marcas m ON m.id = i.marca_id
--   WHERE YEAR(v.data_venda) = :ano AND MONTH(v.data_venda) = :mes
--   GROUP BY m.id, m.nome;
