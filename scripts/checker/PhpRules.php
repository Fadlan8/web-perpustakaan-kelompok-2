<?php

declare(strict_types=1);

final class PhpRules
{
    private const BANNED = [
        'var_dump', 'print_r', 'var_export', 'dd', 'dump',
        'eval', 'exec', 'shell_exec', 'passthru', 'system',
    ];

    private PhpLintRunner $linter;

    public function __construct()
    {
        $this->linter = new PhpLintRunner();
    }

    public function check(string $path, string $relative, string $content): array
    {
        $errors = [];
        $lintError = $this->linter->lint($path);
        if ($lintError !== null) {
            $errors[] = ['file' => $relative, 'rule' => 'php-lint', 'detail' => $lintError];
        }
        $tokens = token_get_all($content);
        for ($i = 0, $n = count($tokens); $i < $n; $i++) {
            $token = $tokens[$i];
            if ($token === '@') {
                $errors[] = ['file' => $relative, 'rule' => 'error-suppression', 'detail' => '@ prohibited'];
                continue;
            }
            if (is_array($token)) {
                $this->checkToken($token, $tokens, $i, $relative, $errors);
            }
        }
        return $errors;
    }

    private function checkToken(array $tok, array $tokens, int $idx, string $rel, array &$errors): void
    {
        [$id, $text, $line] = $tok;
        if ($id === T_COMMENT || $id === T_DOC_COMMENT) {
            $errors[] = ['file' => $rel, 'rule' => 'prohibited-comment', 'detail' => 'Line ' . $line];
            return;
        }
        if ($id === T_EVAL) {
            $errors[] = ['file' => $rel, 'rule' => 'prohibited-eval', 'detail' => 'Line ' . $line];
            return;
        }
        if ($id === T_STRING && in_array(strtolower($text), self::BANNED, true)) {
            if (!$this->prevIsMethodOp($tokens, $idx) && $this->nextIsParen($tokens, $idx)) {
                $errors[] = ['file' => $rel, 'rule' => 'debug-or-exec', 'detail' => $text . ' line ' . $line];
            }
            return;
        }
        if ($id === T_INLINE_HTML) {
            $this->checkHtml($text, $line, $rel, $errors);
        }
    }

    private function prevIsMethodOp(array $tokens, int $idx): bool
    {
        for ($j = $idx - 1; $j >= 0; $j--) {
            if (is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
                continue;
            }
            return is_array($tokens[$j]) && in_array(
                $tokens[$j][0],
                [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON],
                true
            );
        }
        return false;
    }

    private function nextIsParen(array $tokens, int $idx): bool
    {
        for ($j = $idx + 1, $n = count($tokens); $j < $n; $j++) {
            if (is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
                continue;
            }
            return $tokens[$j] === '(';
        }
        return false;
    }

    private function checkHtml(string $html, int $line, string $rel, array &$errors): void
    {
        if (str_contains($html, '<!--')) {
            $errors[] = ['file' => $rel, 'rule' => 'prohibited-comment', 'detail' => 'HTML line ' . $line];
        }
        if (preg_match('/<\s*style\b/i', $html) === 1 || preg_match('/<\s*script(?![^>]*\bsrc\s*=)[^>]*>/i', $html) === 1) {
            $errors[] = ['file' => $rel, 'rule' => 'inline-tag', 'detail' => 'Tag near line ' . $line];
        }
        if (preg_match('/\s(style|on[a-z]+)\s*=/i', $html) === 1) {
            $errors[] = ['file' => $rel, 'rule' => 'inline-attr', 'detail' => 'Attr near line ' . $line];
        }
    }
}
