<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class NotificationQuery
{
    public function __construct(private Database $db)
    {
    }

    public function paginateForUser(int $userId, int $page, int $perPage): array
    {
        $cStmt = $this->db->connection()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid');
        $cStmt->execute(['uid' => $userId]);
        $total = (int) $cStmt->fetchColumn();
        $stmt = $this->db->connection()->prepare(
            'SELECT id, event_key, type, title, message, action_path, read_at, created_at '
            . 'FROM notifications WHERE user_id = :uid ORDER BY id DESC LIMIT :lim OFFSET :off'
        );
        $stmt->bindValue(':uid', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':lim', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':off', ($page - 1) * $perPage, \PDO::PARAM_INT);
        $stmt->execute();
        return ['items' => $stmt->fetchAll(), 'total' => $total];
    }

    public function markOneRead(int $userId, int $notificationId, string $nowUtc): int
    {
        $stmt = $this->db->connection()->prepare(
            'UPDATE notifications SET read_at = :ra WHERE id = :id AND user_id = :uid AND read_at IS NULL'
        );
        $stmt->execute(['ra' => $nowUtc, 'id' => $notificationId, 'uid' => $userId]);
        return $stmt->rowCount();
    }

    public function markAllRead(int $userId, string $nowUtc): int
    {
        $stmt = $this->db->connection()->prepare(
            'UPDATE notifications SET read_at = :ra WHERE user_id = :uid AND read_at IS NULL'
        );
        $stmt->execute(['ra' => $nowUtc, 'uid' => $userId]);
        return $stmt->rowCount();
    }

    public function listLoansNeedingDueAlerts(string $nowUtc, string $soonCutoffUtc, int $limit = 30): array
    {
        $sql = "SELECT l.id, l.loan_code, l.due_at, b.title AS book_title, m.user_id "
            . "FROM loans l INNER JOIN books b ON b.id = l.book_id "
            . "INNER JOIN members m ON m.id = l.member_id "
            . "WHERE l.status = 'borrowed' AND l.due_at <= :cutoff ORDER BY l.due_at ASC LIMIT :lim";
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->bindValue(':cutoff', $soonCutoffUtc);
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
