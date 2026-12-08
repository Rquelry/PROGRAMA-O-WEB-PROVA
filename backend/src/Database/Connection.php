<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

final class Connection
{
    public static function create(string $dsn, ?string $user = null, ?string $password = null): PDO
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if (str_starts_with($dsn, 'mysql:')) {
            // MySQL reports matched rows, so unchanged updates are not mistaken for 404s.
            $options[PDO::MYSQL_ATTR_FOUND_ROWS] = true;
        }

        $pdo = new PDO($dsn, $user, $password, $options);

        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA busy_timeout = 5000');
        }

        return $pdo;
    }
}
