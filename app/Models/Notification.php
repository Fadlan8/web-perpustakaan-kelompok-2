<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Notification
{
    public function __construct(private Database $db)
    {
    }

    public function insertIgnore(
        int $userId,
        string $eventKey,
        string $type,
        string $title,
        string $message,
        ?string $actionPath,
        string $createdAt
    ): void {
        $sql = 'INSERT IGNORE INTO notifications '
            . '(user_id, event_key, type, title, message, action_path, created_at) '
            . 'VALUES (:uid, :ek, :tp, :tl, :msg, :ap, :ca)';
        $this->db->connection()->prepare($sql)->execute([
            'uid' => $userId,
            'ek' => $eventKey,
            'tp' => $type,
            'tl' => $title,
            'msg' => $message,
            'ap' => $actionPath,
            'ca' => $createdAt,
        ]);
    }

    public function countUnread(int $userId): int
    {
        $stmt = $this->db->connection()->prepare(
            'SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND read_at IS NULL'
        );
        $stmt->execute(['uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }
}
