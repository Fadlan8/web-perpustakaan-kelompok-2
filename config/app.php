<?php

declare(strict_types=1);

return static function (array $env, string $baseDir): array {
    return [
        'name' => $env['APP_NAME'] ?? 'RUANGMP',
        'env' => $env['APP_ENV'] ?? 'local',
        'debug' => ($env['APP_DEBUG'] ?? 'false') === 'true',
        'url' => rtrim($env['APP_URL'] ?? 'http://ruangmp.local', '/'),
        'timezone' => $env['APP_TIMEZONE'] ?? 'Asia/Jakarta',
        'key' => $env['APP_KEY'] ?? '',
        'base_dir' => $baseDir,
    ];
};
