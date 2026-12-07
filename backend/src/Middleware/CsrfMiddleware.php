<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Middleware\MiddlewareInterface;
use App\Core\CsrfTokenManager;
use App\Exceptions\CsrfException;

final class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly CsrfTokenManager $csrfTokenManager
    ) {
    }

    public function process(
        Request $request,
        callable $next
    ): void {
        $safeMethods = ['GET', 'HEAD', 'OPTIONS'];

        if (in_array($request->getMethod(), $safeMethods, true)) {
            $next($request);
            return;
        }

        $token = $request->getHeader('x-csrf-token');

        if (!$this->csrfTokenManager->isValid($token)) {
            throw new CsrfException(
                'Invalid or missing CSRF token.'
            );
        }

        $next($request);
    }
}