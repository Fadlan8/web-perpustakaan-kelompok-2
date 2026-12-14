<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\HttpException;

final class Router
{
    private array $routes = [];

    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function match(Request $request): array
    {
        $path = $request->path();
        $method = $request->method();
        $pathMatched = false;
        foreach ($this->routes as $route) {
            $params = $this->matchPath($route['pattern'], $path);
            if ($params === null) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] === $method) {
                return [
                    'handler' => $route['handler'],
                    'middleware' => $route['middleware'],
                    'params' => $params,
                ];
            }
        }
        if ($pathMatched) {
            throw new HttpException(405, 'Metode HTTP tidak diizinkan.');
        }
        throw new HttpException(404, 'Halaman tidak ditemukan.');
    }

    private function add(string $method, string $path, array $handler, array $middleware): void
    {
        $this->routes[] = [
            'method' => $method,
            'pattern' => $path,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    private function matchPath(string $pattern, string $path): ?array
    {
        if (!str_contains($pattern, ':id')) {
            return $pattern === $path ? [] : null;
        }
        $regex = '#^' . str_replace(':id', '(?P<id>[1-9][0-9]*)', $pattern) . '$#';
        if (preg_match($regex, $path, $matches) !== 1) {
            return null;
        }
        return ['id' => (int) $matches['id']];
    }
}
