<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    private function __construct(
        private readonly int $statusCode,
        private readonly array $headers,
        private readonly array $body
    ) {
    }

    public static function success(
        mixed $data = null,
        string $message = 'Success',
        int $statusCode = 200,
        array $meta = []
    ): self {
        return new self(
            statusCode: $statusCode,
            headers: ['Content-Type' => 'application/json; charset=utf-8'],
            body: [
                'success' => true,
                'message' => $message,
                'data' => $data,
                'errors' => null,
                'meta' => empty($meta) ? null : $meta,
            ]
        );
    }

    public static function error(
        string $message = 'An error occurred',
        array $errors = [],
        int $statusCode = 400
    ): self {
        return new self(
            statusCode: $statusCode,
            headers: ['Content-Type' => 'application/json; charset=utf-8'],
            body: [
                'success' => false,
                'message' => $message,
                'data' => null,
                'errors' => empty($errors) ? null : $errors,
                'meta' => null,
            ]
        );
    }

    public function send(): void
    {
        http_response_code($this->statusCode);

        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }

        echo json_encode(
            $this->body,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }
}