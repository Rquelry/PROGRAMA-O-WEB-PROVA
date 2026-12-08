<?php

declare(strict_types=1);

namespace App\Config;

use RuntimeException;

final class Config
{
    public static function dbPath(): string
    {
        $path = getenv('DB_PATH');

        if (is_string($path) && $path !== '') {
            return $path;
        }

        return dirname(__DIR__, 2) . '/var/pessoas.sqlite';
    }

    public static function databaseDsn(): string
    {
        $dsn = getenv('DB_DSN');

        return is_string($dsn) && $dsn !== '' ? $dsn : 'sqlite:' . self::dbPath();
    }

    public static function databaseUser(): ?string
    {
        $user = getenv('DB_USER');

        return is_string($user) && $user !== '' ? $user : null;
    }

    public static function databasePassword(): ?string
    {
        $password = getenv('DB_PASSWORD');

        return is_string($password) ? $password : null;
    }

    public static function loginUsername(): string
    {
        $username = getenv('APP_LOGIN_USERNAME');

        if (!is_string($username) || $username === '') {
            throw new RuntimeException('APP_LOGIN_USERNAME precisa estar configurado.');
        }

        return $username;
    }

    public static function loginPassword(): string
    {
        $password = getenv('APP_LOGIN_PASSWORD');

        if (!is_string($password) || $password === '') {
            throw new RuntimeException('APP_LOGIN_PASSWORD precisa estar configurado.');
        }

        return $password;
    }

    public static function sessionCookieSecure(): bool
    {
        return getenv('SESSION_COOKIE_SECURE') === '1';
    }

    /**
     * Origens autorizadas a chamar a API pelo navegador (CORS).
     *
     * @return string[]
     */
    public static function corsAllowedOrigins(): array
    {
        $value = getenv('CORS_ALLOWED_ORIGINS');

        if (!is_string($value) || trim($value) === '') {
            return ['http://localhost:8080', 'http://127.0.0.1:8080'];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }
}
