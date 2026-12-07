<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\CsrfTokenManager;
use App\Exceptions\ValidationException;
use App\Services\AuthService;

final class AuthController
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly CsrfTokenManager $csrfTokenManager

    ) {}

    public function login(Request $request): void
    {
        $body = $request->getBody();

        $email = $body['email'] ?? null;
        $password = $body['password'] ?? null;

        $errors = [];

        if (!is_string($email) || trim($email) === '') {
            $errors['email'] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email address.';
        }

        if (!is_string($password) || $password === '') {
            $errors['password'] = 'Password is required.';
        }

        if (!empty($errors)) {
            throw new ValidationException(
                'Invalid login data.',
                $errors
            );
        }

        $user = $this->authService->login($email, $password);

        Response::success(
            data: [
                'user' => $user->toPublicArray(),
                'csrf_token' => $this->csrfTokenManager->getToken(),
            ],
            message: 'Login successful.'
        )->send();
    }

    public function logout(): void
    {
        $this->authService->logout();

        Response::success(
            message: 'Logout successful.'
        )->send();
    }

    public function me(): void
    {
        $user = $this->authService->getCurrentUser();

        Response::success(
            data: [
                'authenticated' => $user !== null,
                'user' => $user?->toPublicArray()
            ]
        )->send();
    }

    public function csrfToken(): void
    {
        Response::success(
            data: [
                'csrf_token' => $this->csrfTokenManager->getToken(),
            ],
            message: 'CSRF token generated.'
        )->send();
    }
}
