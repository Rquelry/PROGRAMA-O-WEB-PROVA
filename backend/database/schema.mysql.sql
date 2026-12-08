CREATE TABLE IF NOT EXISTS pessoas (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nome           VARCHAR(120) NOT NULL,
    cpf            CHAR(11) NOT NULL UNIQUE,
    rg             VARCHAR(20) NOT NULL,
    nome_genitora  VARCHAR(120) NOT NULL,
    criado_em      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                   ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_pessoas_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vendas (
    id                       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    cliente                  VARCHAR(120) NOT NULL,
    produto                  VARCHAR(120) NOT NULL,
    quantidade               INT UNSIGNED NOT NULL,
    valor_unitario_centavos  BIGINT UNSIGNED NOT NULL,
    criado_em                TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (quantidade > 0),
    CHECK (valor_unitario_centavos > 0),
    INDEX idx_vendas_criado_em (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
