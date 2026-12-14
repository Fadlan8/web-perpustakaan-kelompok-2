<?php

declare(strict_types=1);

namespace App\Core;

final class EnvLoader
{
    private const ALLOWED_KEYS = [
        'APP_NAME',
        'APP_ENV',
        'APP_DEBUG',
        'APP_URL',
        'APP_TIMEZONE',
        'APP_KEY',
        'DB_HOST',
        'DB_PORT',
        'DB_DATABASE',
        'DB_USERNAME',
        'DB_PASSWORD',
        'SESSION_IDLE_MINUTES',
        'SESSION_MAX_HOURS',
        'UPLOAD_MAX_SIZE',
    ];

    public static function load(string $path): array
    {
        $values = [];
        if (!is_file($path)) {
            return $values;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return $values;
        }
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            if (!in_array($key, self::ALLOWED_KEYS, true)) {
                continue;
            }
            $raw = trim(substr($trimmed, $pos + 1));
            $values[$key] = self::stripQuotes($raw);
        }
        return $values;
    }

    private static function stripQuotes(string $value): string
    {
        $len = strlen($value);
        if ($len >= 2) {
            $first = $value[0];
            $last = $value[$len - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                return substr($value, 1, -1);
            }
        }
        return $value;
    }
}
