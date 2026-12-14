<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class AuditLog
{
    public function __construct(private Database $db)
    {
    }

    public function insert(
        ?int $actorId,
        string $action,
        ?string $entityType,
        ?int $entityId,
        ?string $oldJson,
        ?string $newJson,
        string $createdAt
    ): void {
        $sql = 'INSERT INTO audit_logs (actor_id, action, entity_type, entity_id, old_values, new_values, created_at) '
            . 'VALUES (:actor_id, :action, :entity_type, :entity_id, :old_values, :new_values, :created_at)';
        $this->db->connection()->prepare($sql)->execute([
            'actor_id' => $actorId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldJson,
            'new_values' => $newJson,
            'created_at' => $createdAt,
        ]);
    }
}
