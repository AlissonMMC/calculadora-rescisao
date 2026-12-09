-- Uploads temporários da contestação V2. Aplicar primeiro em teste.
CREATE TABLE IF NOT EXISTS contestacao_upload_lotes (
 id CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 expira_em DATETIME NOT NULL,
 total_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (id),
 KEY idx_upload_expira (expira_em),
 KEY idx_upload_usuario (usuario_id),
 FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS contestacao_upload_fotos (
 lote_id CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 chave CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 nome_arquivo VARCHAR(255) NOT NULL,
 mime_type VARCHAR(40) NOT NULL,
 tamanho INT UNSIGNED NOT NULL,
 hash_sha256 CHAR(64) CHARACTER SET ascii NOT NULL,
 conteudo MEDIUMBLOB NOT NULL,
 PRIMARY KEY (lote_id,chave),
 FOREIGN KEY (lote_id) REFERENCES contestacao_upload_lotes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
