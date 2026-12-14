<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $errors = [];

    public function required(string $field, string $value, string $label): void
    {
        if (trim($value) === '') {
            $this->addError($field, $label . ' wajib diisi.');
        }
    }

    public function maxLen(string $field, string $value, int $max, string $label): void
    {
        if (mb_strlen($value, 'UTF-8') > $max) {
            $this->addError($field, sprintf('%s maksimal %d karakter.', $label, $max));
        }
    }

    public function minLen(string $field, string $value, int $min, string $label): void
    {
        if (mb_strlen($value, 'UTF-8') < $min) {
            $this->addError($field, sprintf('%s minimal %d karakter.', $label, $min));
        }
    }

    public function regex(string $field, string $value, string $pattern, string $message): void
    {
        if (preg_match($pattern, $value) !== 1) {
            $this->addError($field, $message);
        }
    }

    public function intRange(string $field, int $value, int $min, int $max, string $label): void
    {
        if ($value < $min || $value > $max) {
            $this->addError($field, sprintf('%s harus antara %d sampai %d.', $label, $min, $max));
        }
    }

    public function inList(string $field, string $value, array $allowed, string $label): void
    {
        if (!in_array($value, $allowed, true)) {
            $this->addError($field, $label . ' tidak valid.');
        }
    }

    public function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }

    public function fails(): bool
    {
        return count($this->errors) > 0;
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
