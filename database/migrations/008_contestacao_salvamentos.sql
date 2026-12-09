CREATE TABLE IF NOT EXISTS contestacao_salvamentos (
    lote_id CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    usuario_id BIGINT UNSIGNED NOT NULL,
    payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    contestacao_id BIGINT UNSIGNED NULL,
    total_fotos INT UNSIGNED NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (lote_id),
    KEY idx_salvamentos_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
