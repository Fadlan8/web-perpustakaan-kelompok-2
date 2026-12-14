<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    public function __construct(
        private string $method,
        private string $path,
        private array $query,
        private array $post,
        private array $files,
        private array $server
    ) {
        $this->method = strtoupper($method);
        $this->path = self::normalizePath($path);
    }

    public static function fromGlobals(string $basePath = ''): self
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $rawPath = (string) parse_url($uri, PHP_URL_PATH);
        if ($basePath !== '' && str_starts_with($rawPath, $basePath)) {
            $rawPath = substr($rawPath, strlen($basePath)) ?: '/';
        }
        return new self(
            (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            $rawPath,
            $_GET,
            $_POST,
            $_FILES,
            $_SERVER
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function queryString(string $key, string $default = ''): string
    {
        $val = $this->query[$key] ?? null;
        return is_string($val) ? trim($val) : $default;
    }

    public function queryInt(string $key, int $default = 0): int
    {
        $val = $this->query[$key] ?? null;
        if (is_string($val) && preg_match('/^[0-9]+$/', $val) === 1) {
            return (int) $val;
        }
        return $default;
    }

    public function postString(string $key, bool $trim = true): string
    {
        $val = $this->post[$key] ?? null;
        if (!is_string($val)) {
            return '';
        }
        return $trim ? trim($val) : $val;
    }

    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        return is_array($file) ? $file : null;
    }

    public function remoteAddr(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    public function isHttps(): bool
    {
        $https = (string) ($this->server['HTTPS'] ?? '');
        return $https !== '' && strtolower($https) !== 'off';
    }

    private static function normalizePath(string $path): string
    {
        $clean = '/' . trim($path, '/');
        return $clean === '' ? '/' : $clean;
    }
}
