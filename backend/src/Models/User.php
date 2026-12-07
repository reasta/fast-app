<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use DateTimeImmutable;

final readonly class User
{
    public function __construct(
        public ?int $id,
        public string $externalId,
        public string $email,
        private string $passwordHash,
        public UserRole $role,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $updatedAt = null,
    ) {
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function toPublicArray(): array
    {
        return [
            'external_id' => $this->externalId,
            'email' => $this->email,
            'role' => $this->role->value,
            'created_at' => $this->createdAt?->format(DATE_ATOM),
            'updated_at' => $this->updatedAt?->format(DATE_ATOM),
        ];
    }
}