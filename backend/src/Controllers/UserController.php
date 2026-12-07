<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Exceptions\ValidationException;
use App\Services\UserService;

final class UserController
{
    public function __construct(
        private readonly UserService $userService
    ) {}

    public function register(Request $request): void
    {
        $body = $request->getBody();

        $email = $body['email'] ?? null;
        $password = $body['password'] ?? null;

        $errors = [];

        if (!is_string($email)) {
            $errors['email'] = 'Email is required.';
        }

        if (!is_string($password)) {
            $errors['password'] = 'Password is required.';
        }

        if (!empty($errors)) {
            throw new ValidationException(
                'Invalid registration data.',
                $errors
            );
        }

        $user = $this->userService->register(
            $email,
            $password
        );

        Response::success(
            data: $user->toPublicArray(),
            message: 'User registered successfully.',
            statusCode: 201
        )->send();
    }

    public function index(): void
    {
        $users = $this->userService->getAllUsers();

        Response::success(
            ['items' => $users],
            'Users retrieved.'
        )->send();
    }

    public function updateRole(Request $request): void
    {
        $externalId = $request->getRouteParams()['id'] ?? '';
        $body = $request->getBody();

        $admin = $request->getAttribute('user');

        $updatedUser = $this->userService->changeRole(
            externalId: $externalId,
            roleValue: $body['role'] ?? '',
            adminId: $admin->id
        );

        Response::success(
            $updatedUser->toPublicArray(),
            'User role updated.'
        )->send();
    }
}
