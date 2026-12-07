<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ActivityAction;
use App\Core\SessionManager;
use App\Core\CsrfTokenManager;
use App\Exceptions\AuthenticationException;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\ActivityLoggerService;
use RuntimeException;

class AuthService
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly SessionManager $sessionManager,
        private readonly CsrfTokenManager $csrfTokenManager,
        private readonly ActivityLoggerService $activityLogger
    ) {}

    public function login(string $email, string $password): User
    {
        $user = $this->userRepository->findByEmail(
            strtolower(trim($email))
        );

        if (
            $user === null ||
            !password_verify($password, $user->getPasswordHash())
        ) {
            $this->activityLogger->log(
                action: ActivityAction::LOGIN,
                userId: $user?->id,
                metadata: [
                    'success' => false,
                    'reason' => 'invalid_credentials'
                ]
            );
            throw new AuthenticationException(
                'Invalid email or password.'
            );
        }

        if ($user->id === null) {
            $this->activityLogger->log(
                action: ActivityAction::LOGIN,
                userId: $user?->id,
                metadata: [
                    'success' => false,
                    'reason' => 'invalid_credentials'
                ]
            );
            throw new RuntimeException(
                'Cannot authenticate a user without an ID.'
            );
        }

        $this->sessionManager->regenerate();
        $this->csrfTokenManager->regenerateToken();
        $this->sessionManager->set('user_id', $user->id);

        $this->activityLogger->log(
            action: ActivityAction::LOGIN,
            userId: $user->id,
            metadata: [
                'success' => true
            ]
        );

        return $user;
    }

    public function logout(): void
    {
        $userId = $this->sessionManager->get('user_id');

        $this->sessionManager->destroy();

        $this->activityLogger->log(
            action: ActivityAction::LOGOUT,
            userId: is_int($userId) ? $userId : null
        );
    }

    public function getCurrentUser(): ?User
    {
        $userId = $this->sessionManager->get('user_id');

        if (!is_int($userId)) {
            return null;
        }

        $user = $this->userRepository->findById($userId);

        if ($user === null) {
            $this->sessionManager->destroy();
            return null;
        }

        return $user;
    }
}
