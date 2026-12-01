-- Execute uma vez no banco fichario_revendedora para atualizar uma instalação existente.
CREATE TABLE IF NOT EXISTS configuracoes_financeiras (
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

INSERT IGNORE INTO configuracoes_financeiras
  (id, calculo_lucro, retirada_tipo, retirada_percentual, reserva_tipo, reserva_valor)
VALUES (1, 'marca', 'percent', 0.00, 'custom', 0.00);
