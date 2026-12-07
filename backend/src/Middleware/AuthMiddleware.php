<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Middleware\MiddlewareInterface;
use App\Exceptions\AuthenticationException;
use App\Services\AuthService;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    public function process(
        Request $request,
        callable $next
    ): void {
        $user = $this->authService->getCurrentUser();

        if ($user === null) {
            throw new AuthenticationException(
                'Authentication required.'
            );
        }

        $request = $request->withAttribute('user', $user);

        $next($request);
    }
}
