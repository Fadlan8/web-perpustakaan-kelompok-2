<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    private int $status = 200;
    private array $headers = [];
    private string $body = '';
    private ?string $filePath = null;
    private bool $noStore = false;

    public function status(int $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function header(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function noStore(): self
    {
        $this->noStore = true;
        return $this;
    }

    public function html(string $content, int $status = 200): self
    {
        $this->status = $status;
        $this->headers['Content-Type'] = 'text/html; charset=UTF-8';
        $this->body = $content;
        return $this;
    }

    public function redirect(string $path, int $status = 303): self
    {
        $safePath = str_starts_with($path, '/') && !str_starts_with($path, '//') ? $path : '/';
        $this->status = $status;
        $this->headers['Location'] = $safePath;
        $this->body = '';
        return $this;
    }

    public function file(string $absolutePath, string $mimeType): self
    {
        $this->status = 200;
        $this->headers['Content-Type'] = $mimeType;
        $this->headers['Content-Length'] = (string) filesize($absolutePath);
        $this->filePath = $absolutePath;
        return $this;
    }

    public function csv(string $filename, string $content): self
    {
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) ?? 'report.csv';
        $this->status = 200;
        $this->noStore = true;
        $this->headers['Content-Type'] = 'text/csv; charset=UTF-8';
        $this->headers['Content-Disposition'] = 'attachment; filename="' . $safeName . '"';
        $this->body = $content;
        return $this;
    }

    public function send(): void
    {
        http_response_code($this->status);
        $this->sendSecurityHeaders();
        if ($this->noStore) {
            header('Cache-Control: no-store, no-cache, must-revalidate, private');
            header('Pragma: no-cache');
        }
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        if ($this->filePath !== null && is_file($this->filePath)) {
            readfile($this->filePath);
            return;
        }
        echo $this->body;
    }

    private function sendSecurityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        header(
            "Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; "
            . "img-src 'self' data:; font-src 'self'; object-src 'none'; "
            . "base-uri 'self'; frame-ancestors 'none'; form-action 'self'"
        );
    }
}
