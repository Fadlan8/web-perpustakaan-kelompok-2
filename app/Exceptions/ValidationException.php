<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class ValidationException extends RuntimeException
{
    private array $errors;

    public function __construct(array $errors, string $message = 'Validasi gagal.')
    {
        parent::__construct($message, 422);
        $this->errors = $errors;
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
