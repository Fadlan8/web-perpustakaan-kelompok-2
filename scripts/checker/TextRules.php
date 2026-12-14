<?php

declare(strict_types=1);

final class TextRules
{
    private const MAX_LINES = 100;
    private const MAX_LINE_LEN = 160;

    public function check(string $relative, string $ext, string $content): array
    {
        $errors = [];
        $normalized = str_replace(["\r\n", "\r"], "\n", $content);
        if (str_ends_with($normalized, "\n")) {
            $normalized = substr($normalized, 0, -1);
        }
        $lines = $normalized === '' ? [] : explode("\n", $normalized);
        $count = count($lines);
        if ($count > self::MAX_LINES) {
            $errors[] = ['file' => $relative, 'rule' => 'max-lines', 'detail' => $count . ' lines (max 100)'];
        }
        foreach ($lines as $idx => $line) {
            if (strlen($line) > self::MAX_LINE_LEN) {
                $errors[] = ['file' => $relative, 'rule' => 'line-length', 'detail' => 'Line ' . ($idx + 1) . ' exceeds ' . self::MAX_LINE_LEN];
            }
        }
        if ($ext === 'js') {
            $this->checkJs($relative, $lines, $errors);
        } elseif ($ext === 'css') {
            $this->checkCss($relative, $lines, $errors);
        } elseif ($ext === 'sql') {
            $this->checkSql($relative, $lines, $errors);
        } elseif ($ext === 'html') {
            $this->checkHtml($relative, $lines, $errors);
        }
        return $errors;
    }

    private function checkJs(string $relative, array $lines, array &$errors): void
    {
        foreach ($lines as $idx => $line) {
            $ln = $idx + 1;
            $noStr = preg_replace('/(["\'])(?:\\\\.|(?!\1).)*\1/', '""', $line) ?? $line;
            if (str_contains($noStr, '/*') || str_contains($noStr, '//')) {
                $errors[] = ['file' => $relative, 'rule' => 'prohibited-comment', 'detail' => 'JS comment line ' . $ln];
            }
            if (preg_match('/\b(console\.(log|debug)|debugger|alert)\b/', $noStr) === 1) {
                $errors[] = ['file' => $relative, 'rule' => 'debug-js', 'detail' => 'Debug call line ' . $ln];
            }
        }
    }

    private function checkCss(string $relative, array $lines, array &$errors): void
    {
        foreach ($lines as $idx => $line) {
            if (str_contains($line, '/*')) {
                $errors[] = ['file' => $relative, 'rule' => 'prohibited-comment', 'detail' => 'CSS comment line ' . ($idx + 1)];
            }
        }
    }

    private function checkSql(string $relative, array $lines, array &$errors): void
    {
        foreach ($lines as $idx => $line) {
            $ln = $idx + 1;
            $noStr = preg_replace("/'(?:''|[^'])*'/", "''", $line) ?? $line;
            if (str_contains($noStr, '/*') || preg_match('/(^|\s)--(\s|$)/', $noStr) === 1 || str_contains($noStr, '#')) {
                $errors[] = ['file' => $relative, 'rule' => 'prohibited-comment', 'detail' => 'SQL comment line ' . $ln];
            }
            if (preg_match('/\bSELECT\s+\*/i', $noStr) === 1) {
                $errors[] = ['file' => $relative, 'rule' => 'select-star', 'detail' => 'SELECT * at line ' . $ln];
            }
        }
    }

    private function checkHtml(string $relative, array $lines, array &$errors): void
    {
        foreach ($lines as $idx => $line) {
            $ln = $idx + 1;
            if (str_contains($line, '<!--')) {
                $errors[] = ['file' => $relative, 'rule' => 'prohibited-comment', 'detail' => 'HTML comment line ' . $ln];
            }
            if (preg_match('/<\s*(script|style)\b/i', $line) === 1 || preg_match('/\s(style|on[a-z]+)\s*=/i', $line) === 1) {
                $errors[] = ['file' => $relative, 'rule' => 'inline-code', 'detail' => 'Inline script/style line ' . $ln];
            }
        }
    }
}
