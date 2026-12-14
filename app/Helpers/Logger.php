<?php

declare(strict_types=1);

namespace App\Helpers;

final class Logger
{
    private string $logFile;

    public function __construct(string $logFile)
    {
        $this->logFile = $logFile;
    }

    public function error(string $message, array $context = []): void
    {
        $safe = array_filter(
            $context,
            static fn (string $k): bool => !in_array(strtolower($k), ['password', 'token', 'secret', '_csrf'], true),
            ARRAY_FILTER_USE_KEY
        );
        $line = sprintf(
            "[%s] ERROR: %s %s\n",
            DateTimeHelper::nowUtc(),
            $message,
            $safe === [] ? '' : json_encode($safe, JSON_UNESCAPED_SLASHES)
        );
        error_log($line, 3, $this->logFile);
    }
}
