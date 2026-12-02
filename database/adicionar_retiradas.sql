-- Execute uma vez no banco fichario_revendedora para habilitar o registro de retiradas.
USE fichario_revendedora;

CREATE TABLE IF NOT EXISTS retiradas (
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
