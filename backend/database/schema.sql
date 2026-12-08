-- Esquema do banco de dados (SQLite).
-- Executado por bin/init-db.php na subida do container; é idempotente.

CREATE TABLE IF NOT EXISTS pessoas (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    nome           TEXT NOT NULL,
    cpf            TEXT NOT NULL UNIQUE,
    rg             TEXT NOT NULL,
    nome_genitora  TEXT NOT NULL,
    criado_em      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
    atualizado_em  TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);

CREATE INDEX IF NOT EXISTS idx_pessoas_nome ON pessoas (nome);

CREATE TABLE IF NOT EXISTS vendas (
    id                       INTEGER PRIMARY KEY AUTOINCREMENT,
    cliente                  TEXT NOT NULL,
    produto                  TEXT NOT NULL,
    quantidade               INTEGER NOT NULL CHECK (quantidade > 0),
    valor_unitario_centavos  INTEGER NOT NULL CHECK (valor_unitario_centavos > 0),
    criado_em                TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);
