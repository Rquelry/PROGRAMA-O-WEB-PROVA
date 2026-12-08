<?php

declare(strict_types=1);

namespace App\Service;

final class AuthenticationService
{
    public function __construct(
        private readonly string $username,
        private readonly string $password,
    ) {
    }

    public function authenticate(string $username, string $password): bool
    {
        return hash_equals($this->username, $username)
            && hash_equals($this->password, $password);
    }

    /** @return array{username: string, password: string} */
    public function demoCredentials(): array
    {
        return ['username' => $this->username, 'password' => $this->password];
    }
}
