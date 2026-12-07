<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\MethodNotAllowedException;
use App\Exceptions\AuthenticationException;
use App\Exceptions\AuthorizationException;
use App\Exceptions\NotFoundException;
use App\Exceptions\UserAlreadyExistsException;
use App\Exceptions\ValidationException;
use App\Exceptions\CsrfException;
use App\Exceptions\FileNotFoundException;
use App\Core\Response;

use Throwable;

final class ExceptionHandler
{
    public static function handle(Throwable $exception): void
    {
        if ($exception instanceof ValidationException) {
            Response::error(
                message: $exception->getMessage(),
                errors: $exception->getErrors(),
                statusCode: 422
            )->send();

            return;
        }

        if ($exception instanceof UserAlreadyExistsException) {
            Response::error(
                message: $exception->getMessage(),
                statusCode: 409
            )->send();

            return;
        }

        if ($exception instanceof AuthenticationException) {
            Response::error(
                message: $exception->getMessage(),
                statusCode: 401
            )->send();

            return;
        }

        if ($exception instanceof AuthorizationException) {
            Response::error(
                message: $exception->getMessage(),
                statusCode: 403
            )->send();

            return;
        }

        if ($exception instanceof MethodNotAllowedException) {
            Response::error(
                message: $exception->getMessage(),
                statusCode: 405
            )->send();

            return;
        }

        if ($exception instanceof NotFoundException) {
            Response::error(
                message: $exception->getMessage(),
                statusCode: 404
            )->send();

            return;
        }

        if ($exception instanceof CsrfException) {
            Response::error(
                message: $exception->getMessage(),
                statusCode: 403
            )->send();

            return;
        }

        if ($exception instanceof FileNotFoundException) {
            Response::error(
                message: $exception->getMessage(),
                statusCode: 404
            )->send();

            return;
        }

        // Log unexpected exceptions, including stack trace.
        error_log((string) $exception);

        // Never expose internal exception details to clients.
        Response::error(
            message: 'An unexpected error occurred.',
            statusCode: 500
        )->send();
    }
}
