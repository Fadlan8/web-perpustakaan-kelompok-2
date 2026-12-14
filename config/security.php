<?php

declare(strict_types=1);

return static function (array $env): array {
    return [
        'session_idle_minutes' => max(1, (int) ($env['SESSION_IDLE_MINUTES'] ?? 30)),
        'session_max_hours' => max(1, (int) ($env['SESSION_MAX_HOURS'] ?? 8)),
        'upload_max_size' => max(1, (int) ($env['UPLOAD_MAX_SIZE'] ?? 5242880)),
        'rate_limit_max_attempts' => 5,
        'rate_limit_window_seconds' => 900,
        'temp_password_hours' => 24,
        'audit_retention_days' => 90,
    ];
};
