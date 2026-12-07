<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Request;
use App\Middleware\MiddlewareInterface;
use App\Exceptions\MethodNotAllowedException;
use App\Exceptions\NotFoundException;
use InvalidArgumentException;

final class Router
{
    private array $routes = [];

    public function get(
        string $uri,
        callable $handler,
        array $middleware = []
    ): void {
        $this->addRoute('GET', $uri, $handler, $middleware);
    }

    public function post(
        string $uri,
        callable $handler,
        array $middleware = []
    ): void {
        $this->addRoute('POST', $uri, $handler, $middleware);
    }

    public function patch(
        string $uri,
        callable $handler,
        array $middleware = []
    ): void {
        $this->addRoute('PATCH', $uri, $handler, $middleware);
    }

    private function addRoute(
        string $method,
        string $uri,
        callable $handler,
        array $middleware
    ): void {
        foreach ($middleware as $item) {
            if (!$item instanceof MiddlewareInterface) {
                throw new InvalidArgumentException(
                    'Invalid route middleware.'
                );
            }
        }

        $this->routes[] = [
            'method' => $method,
            'uri' => $this->normalizeUri($uri),
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->getMethod();
        $uri = $this->normalizeUri($request->getUri());
        $pathExists = false;

        foreach ($this->routes as $route) {
            $params = $this->matchRoute($route['uri'], $uri);

            if ($params === null) {
                continue;
            }

            $pathExists = true;

            if ($route['method'] !== $method) {
                continue;
            }

            $routeRequest = $request->withRouteParams($params);

            $this->runMiddleware(
                $route['middleware'],
                $routeRequest,
                $route['handler']
            );

            return;
        }

        if ($pathExists) {
            throw new MethodNotAllowedException(
                'HTTP method not allowed for this route.'
            );
        }

        throw new NotFoundException('Route not found.');
    }

    private function runMiddleware(
        array $middleware,
        Request $request,
        callable $handler
    ): void {
        $next = $handler;

        foreach (array_reverse($middleware) as $item) {
            $next = static function (Request $request) use (
                $item,
                $next
            ): void {
                $item->process($request, $next);
            };
        }

        $next($request);
    }

    private function matchRoute(
        string $routeUri,
        string $requestUri
    ): ?array {
        $routeSegments = explode('/', trim($routeUri, '/'));
        $requestSegments = explode('/', trim($requestUri, '/'));

        if (count($routeSegments) !== count($requestSegments)) {
            return null;
        }

        $params = [];

        foreach ($routeSegments as $index => $routeSegment) {
            $requestSegment = $requestSegments[$index];

            if (
                str_starts_with($routeSegment, '{') &&
                str_ends_with($routeSegment, '}')
            ) {
                $paramName = substr($routeSegment, 1, -1);

                $params[$paramName] = rawurldecode($requestSegment);

                continue;
            }

            if ($routeSegment !== $requestSegment) {
                return null;
            }
        }

        return $params;
    }

    private function normalizeUri(string $uri): string
    {
        if ($uri !== '/') {
            return rtrim($uri, '/');
        }

        return $uri;
    }
}