<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\SessionManager;

class CsrfTokenManager
{
    private const SESSION_KEY = 'csrf_token';

    public function __construct(
        private readonly SessionManager $sessionManager
    ) {
    }

    public function getToken(): string
    {
        $token = $this->sessionManager->get(self::SESSION_KEY);

        if (!is_string($token)) {
            return $this->regenerateToken();
        }

        return $token;
    }

    public function regenerateToken(): string
    {
        $token = bin2hex(random_bytes(32));

        $this->sessionManager->set(
            self::SESSION_KEY,
            $token
        );

        return $token;
    }

    public function isValid(?string $token): bool
    {
        $expectedToken = $this->sessionManager->get(
            self::SESSION_KEY
        );

        if (
            !is_string($expectedToken) ||
            !is_string($token) ||
            $token === ''
        ) {
            return false;
        }

        return hash_equals($expectedToken, $token);
    }
}