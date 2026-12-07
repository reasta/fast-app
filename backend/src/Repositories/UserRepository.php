<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\UserRole;
use App\Exceptions\NotFoundException;
use App\Models\User;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use Ramsey\Uuid\Uuid;
use RuntimeException;

class UserRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function findById(int $id): ?User
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM users WHERE id = :id LIMIT 1'
        );

        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function findByExternalId(string $externalId): ?User
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM users WHERE external_id = :external_id LIMIT 1'
        );

        $statement->execute([
            'external_id' => $this->uuidToBinary($externalId),
        ]);

        $row = $statement->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM users WHERE email = :email LIMIT 1'
        );

        $statement->execute(['email' => $email]);

        $row = $statement->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function findAll(): array
    {
        $statement = $this->pdo->query(
            'SELECT * FROM users ORDER BY created_at DESC'
        );

        return array_map(
            fn(array $row): User => $this->hydrate($row),
            $statement->fetchAll()
        );
    }

    public function existsByEmail(
        string $email,
        ?int $excludeUserId = null
    ): bool {
        $sql = 'SELECT 1 FROM users WHERE email = :email';

        $params = ['email' => $email];

        if ($excludeUserId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeUserId;
        }

        $sql .= ' LIMIT 1';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchColumn() !== false;
    }

    public function countAdmins(): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM users WHERE role = :role'
        );

        $statement->execute([
            'role' => UserRole::ADMIN->value,
        ]);

        return (int) $statement->fetchColumn();
    }

    public function lockUsersForRoleChange(): void
    {
        $statement = $this->pdo->query(
            'SELECT id FROM users ORDER BY id FOR UPDATE'
        );

        $statement->fetchAll();
    }

    public function create(User $user): User
    {
        if ($user->id !== null) {
            throw new InvalidArgumentException(
                'Cannot create a user that already has an ID.'
            );
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO users (
                external_id,
                email,
                password_hash,
                role
            ) VALUES (
                :external_id,
                :email,
                :password_hash,
                :role
            )'
        );

        $statement->execute([
            'external_id' => $this->uuidToBinary($user->externalId),
            'email' => $user->email,
            'password_hash' => $user->getPasswordHash(),
            'role' => $user->role->value,
        ]);

        $id = (int) $this->pdo->lastInsertId();

        return $this->findById($id)
            ?? throw new RuntimeException(
                'Could not retrieve the newly created user.'
            );
    }

    public function updateRole(int $userId, UserRole $role): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE users
             SET role = :role
             WHERE id = :id'
        );

        $statement->execute([
            'role' => $role->value,
            'id' => $userId,
        ]);

        if (
            $statement->rowCount() === 0 &&
            $this->findById($userId) === null
        ) {
            throw new NotFoundException('User not found.');
        }
    }

    private function hydrate(array $row): User
    {
        return new User(
            id: (int) $row['id'],
            externalId: $this->binaryToUuid($row['external_id']),
            email: $row['email'],
            passwordHash: $row['password_hash'],
            role: UserRole::from($row['role']),
            createdAt: new DateTimeImmutable($row['created_at']),
            updatedAt: new DateTimeImmutable($row['updated_at']),
        );
    }

    private function uuidToBinary(string $uuid): string
    {
        return Uuid::fromString($uuid)->getBytes();
    }

    private function binaryToUuid(string $binary): string
    {
        return Uuid::fromBytes($binary)->toString();
    }
}
