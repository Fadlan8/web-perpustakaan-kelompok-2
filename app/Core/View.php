<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    private string $viewsDir;
    private Csrf $csrf;
    private array $shared = [];

    public function __construct(string $viewsDir, Csrf $csrf)
    {
        $this->viewsDir = rtrim($viewsDir, '/\\');
        $this->csrf = $csrf;
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    public function render(string $template, array $data = [], ?string $layout = null): string
    {
        $vars = array_merge($this->shared, $data, [
            'view' => $this,
            'csrfToken' => $this->csrf->token(),
        ]);
        $content = $this->renderFile($template, $vars);
        if ($layout === null) {
            return $content;
        }
        $vars['content'] = $content;
        return $this->renderFile($layout, $vars);
    }

    public function partial(string $template, array $data = []): string
    {
        $vars = array_merge($this->shared, $data, [
            'view' => $this,
            'csrfToken' => $this->csrf->token(),
        ]);
        return $this->renderFile($template, $vars);
    }

    public function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . $this->e($this->csrf->token()) . '">';
    }

    private function renderFile(string $template, array $vars): string
    {
        $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $template), '/');
        $path = $this->viewsDir . '/' . $clean . '.php';
        if (!is_file($path)) {
            throw new RuntimeException('View not found: ' . $clean);
        }
        extract($vars, EXTR_SKIP);
        ob_start();
        require $path;
        return (string) ob_get_clean();
    }
}
