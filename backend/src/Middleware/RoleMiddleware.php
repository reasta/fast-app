<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Middleware\MiddlewareInterface;
use App\Enums\UserRole;
use App\Exceptions\AuthenticationException;
use App\Exceptions\AuthorizationException;
use App\Models\User;

final class RoleMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly UserRole $requiredRole
    ) {
    }

    public function process(
        Request $request,
        callable $next
    ): void {
        $user = $request->getAttribute('user');

        if (!$user instanceof User) {
            throw new AuthenticationException(
                'Authentication required.'
            );
        }

        if ($user->role !== $this->requiredRole) {
            throw new AuthorizationException(
                'You do not have permission to access this resource.'
            );
        }

        $next($request);
    }
}