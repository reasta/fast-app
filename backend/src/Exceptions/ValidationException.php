<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ValidationException extends AppException
{
    public function __construct(
        string $message,
        private readonly array $errors = []
    ) {
        parent::__construct($message);
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}