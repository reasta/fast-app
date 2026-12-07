<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\ActivityAction;
use App\Exceptions\ValidationException;
use App\Exceptions\UserAlreadyExistsException;
use App\Exceptions\NotFoundException;
use App\Exceptions\AuthorizationException;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Core\TransactionManager;
use PDOException;
use Ramsey\Uuid\Uuid;

final class UserService
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly ActivityLoggerService $activityLogger,
        private readonly TransactionManager $transactionManager 
    ) {
    }

    public function register(string $email, string $password): User
    {
        $email = strtolower(trim($email));

        $errors = [];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email address.';
        }

        if (strlen($password) < 8) {
            $errors['password'] = 'Password must contain at least 8 characters.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Password is too long.';
        }

        if (!empty($errors)) {
            throw new ValidationException(
                'Registration validation failed.',
                $errors
            );
        }

        if ($this->userRepository->existsByEmail($email)) {
            throw new UserAlreadyExistsException(
                'An account with this email already exists.'
            );
        }

        $user = new User(
            id: null,
            externalId: Uuid::uuid7()->toString(),
            email: $email,
            passwordHash: password_hash($password, PASSWORD_DEFAULT),
            role: UserRole::USER
        );

        try {
            $createdUser = $this->userRepository->create($user);

            $this->activityLogger->log(
                action: ActivityAction::REGISTRATION,
                userId: $createdUser->id
            );

            return $createdUser;
        } catch (PDOException $exception) {
            if (
                $exception->getCode() === '23000' &&
                ($exception->errorInfo[1] ?? null) === 1062
            ) {
                throw new UserAlreadyExistsException(
                    'An account with this email already exists.'
                );
            }

            throw $exception;
        }
    }

    public function getAllUsers(): array
    {
        $users = $this->userRepository->findAll();

        return array_map(
            fn(User $user): array => $user->toPublicArray(),
            $users
        );
    }

    public function changeRole(
        string $externalId,
        string $roleValue,
        int $adminId
    ): User {
        $newRole = UserRole::tryFrom($roleValue);

        if ($newRole === null) {
            throw new ValidationException('Invalid user role.');
        }

        return $this->transactionManager->run(
            function () use ($externalId, $newRole, $adminId): User {

                $this->userRepository->lockUsersForRoleChange();

                $user = $this->userRepository->findByExternalId($externalId);

                if ($user === null) {
                    throw new NotFoundException('User not found.');
                }

                if ($user->id === $adminId) {
                    throw new AuthorizationException(
                        'You cannot change your own role.'
                    );
                }

                if (
                    $user->role === UserRole::ADMIN &&
                    $newRole === UserRole::USER &&
                    $this->userRepository->countAdmins() === 1
                ) {
                    throw new AuthorizationException(
                        'At least one administrator must remain.'
                    );
                }

                $this->userRepository->updateRole(
                    $user->id,
                    $newRole
                );

                return $this->userRepository->findById($user->id)
                    ?? throw new NotFoundException('User not found.');
            }
        );
    }
}