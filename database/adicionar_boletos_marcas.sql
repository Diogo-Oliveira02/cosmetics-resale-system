-- Execute uma única vez em bancos Meu Fichário já existentes.
CREATE TABLE IF NOT EXISTS boletos_marcas (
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
