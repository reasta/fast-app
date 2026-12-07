<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private function __construct(
        private readonly string $method,
        private readonly string $uri,
        private readonly array $queryParams,
        private readonly array $body,
        private readonly array $headers,
        private readonly array $routeParams = [],
        private readonly array $attributes = []
    ) {}

    public static function capture(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        $uri = parse_url(
            $_SERVER['REQUEST_URI'] ?? '/',
            PHP_URL_PATH
        ) ?: '/';

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (str_contains($contentType, 'application/json')) {
            $rawBody = file_get_contents('php://input');
            $decodedBody = json_decode($rawBody, true);

            $body = is_array($decodedBody) ? $decodedBody : [];
        } else {
            $body = $_POST;
        }

        return new self(
            method: strtoupper($method),
            uri: $uri,
            queryParams: $_GET,
            body: $body,
            headers: self::collectHeaders()
        );
    }

    private static function collectHeaders(): array
    {
        $headers = [];

        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace(
                    '_',
                    '-',
                    strtolower(substr($key, 5))
                );

                $headers[$name] = $value;
            }
        }

        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['content-type'] = $_SERVER['CONTENT_TYPE'];
        }

        if (isset($_SERVER['CONTENT_LENGTH'])) {
            $headers['content-length'] = $_SERVER['CONTENT_LENGTH'];
        }

        return $headers;
    }

    public function getAttribute(string $name): mixed
    {
        return $this->attributes[$name] ?? null;
    }

    public function withAttribute(string $name, mixed $value): self
    {
        return new self(
            method: $this->method,
            uri: $this->uri,
            queryParams: $this->queryParams,
            body: $this->body,
            headers: $this->headers,
            routeParams: $this->routeParams,
            attributes: [
                ...$this->attributes,
                $name => $value,
            ]
        );
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function getQueryParams(): array
    {
        return $this->queryParams;
    }

    public function getBody(): array
    {
        return $this->body;
    }

    public function getHeader(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function getRouteParams(): array
    {
        return $this->routeParams;
    }

    public function withRouteParams(array $routeParams): self
    {
        return new self(
            method: $this->method,
            uri: $this->uri,
            queryParams: $this->queryParams,
            body: $this->body,
            headers: $this->headers,
            routeParams: $routeParams,
            attributes: $this->attributes
        );
    }
}
