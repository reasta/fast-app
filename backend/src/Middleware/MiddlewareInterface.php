<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;

interface MiddlewareInterface
{
    public function process(
        Request $request,
        callable $next
    ): void;
}