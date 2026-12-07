<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Enums\UserRole;
use App\Models\User;

final class UserFactory
{
    public static function make(
        ?int $id = 10,
        string $email = 'user@example.com',
        string $password = 'secret-password',
        UserRole $role = UserRole::USER,
        string $externalId = '018f47a1-7b2c-7abc-8def-1234567890ab'
    ): User {
        return new User(
            id: $id,
            externalId: $externalId,
            email: $email,
            passwordHash: password_hash($password, PASSWORD_DEFAULT),
            role: $role
        );
    }
}
