<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class DomainException extends RuntimeException
{
    private int $statusCode;

    public function __construct(string $message, int $statusCode = 409)
    {
        parent::__construct($message, $statusCode);
        $this->statusCode = $statusCode;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }
}
