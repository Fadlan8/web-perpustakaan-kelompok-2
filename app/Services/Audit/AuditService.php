<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Helpers\DateTimeHelper;
use App\Helpers\Logger;
use App\Models\AuditLog;
use Throwable;

final class AuditService
{
    private const BLOCKED_KEYS = [
        'password', 'password_hash', 'current_password', 'new_password',
        'password_confirmation', 'temp_password', 'token', '_csrf',
        'address', 'phone', 'secret',
    ];

    public function __construct(private AuditLog $auditLog, private Logger $logger)
    {
    }

    public function record(
        ?int $actorId,
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        $oldJson = $this->encode($oldValues);
        $newJson = $this->encode($newValues);
        $this->auditLog->insert(
            $actorId,
            $action,
            $entityType,
            $entityId,
            $oldJson,
            $newJson,
            DateTimeHelper::nowUtc()
        );
    }

    public function recordSafe(
        ?int $actorId,
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        try {
            $this->record($actorId, $action, $entityType, $entityId, $oldValues, $newValues);
        } catch (Throwable $e) {
            $this->logger->error('Audit write failed: ' . $e->getMessage(), ['action' => $action]);
        }
    }

    private function encode(?array $values): ?string
    {
        if ($values === null || $values === []) {
            return null;
        }
        $filtered = $this->sanitize($values);
        if ($filtered === []) {
            return null;
        }
        return json_encode($filtered, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: null;
    }

    private function sanitize(array $values): array
    {
        $clean = [];
        foreach ($values as $key => $val) {
            if (is_string($key) && in_array(strtolower($key), self::BLOCKED_KEYS, true)) {
                continue;
            }
            $clean[$key] = is_array($val) ? $this->sanitize($val) : $val;
        }
        return $clean;
    }
}
