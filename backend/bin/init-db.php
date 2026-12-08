<?php

declare(strict_types=1);

use App\Config\Config;
use App\Database\Connection;

require dirname(__DIR__) . '/src/autoload.php';

$dsn = Config::databaseDsn();
$driver = strtok($dsn, ':');

if ($driver === 'sqlite') {
    $dbPath = substr($dsn, strlen('sqlite:'));
    $dbDir = dirname($dbPath);
    if (!is_dir($dbDir) && !mkdir($dbDir, 0775, true) && !is_dir($dbDir)) {
        fwrite(STDERR, sprintf("[init-db] Não foi possível criar o diretório: %s%s", $dbDir, PHP_EOL));
        exit(1);
    }
}

$schemaFile = $driver === 'mysql' ? 'schema.mysql.sql' : 'schema.sql';
$schema = file_get_contents(dirname(__DIR__) . '/database/' . $schemaFile);

if ($schema === false) {
    fwrite(STDERR, "[init-db] Arquivo database/schema.sql não encontrado." . PHP_EOL);
    exit(1);
}

Connection::create($dsn, Config::databaseUser(), Config::databasePassword())->exec($schema);

fwrite(STDOUT, sprintf("[init-db] Banco pronto (%s).%s", $driver, PHP_EOL));
