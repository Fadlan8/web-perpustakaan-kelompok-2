<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Helpers\DateTimeHelper;

final class AuditQuery
{
    public function __construct(private Database $db)
    {
    }

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $cStmt = $this->db->connection()->prepare(
            'SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON u.id = a.actor_id' . $where
        );
        $cStmt->execute($params);
        $total = (int) $cStmt->fetchColumn();
        $sql = 'SELECT a.id, a.actor_id, a.action, a.entity_type, a.entity_id, a.created_at, '
            . 'u.username AS actor_username, u.display_name AS actor_name '
            . 'FROM audit_logs a LEFT JOIN users u ON u.id = a.actor_id'
            . $where . ' ORDER BY a.id DESC LIMIT :lim OFFSET :off';
        $stmt = $this->db->connection()->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':lim', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':off', ($page - 1) * $perPage, \PDO::PARAM_INT);
        $stmt->execute();
        return ['items' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT a.id, a.actor_id, a.action, a.entity_type, a.entity_id, '
            . 'a.old_values, a.new_values, a.created_at, u.username AS actor_username, u.display_name AS actor_name '
            . 'FROM audit_logs a LEFT JOIN users u ON u.id = a.actor_id WHERE a.id = :id LIMIT 1';
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    private function buildWhere(array $filters): array
    {
        $clauses = [];
        $params = [];
        if (($filters['action'] ?? '') !== '') {
            $clauses[] = 'a.action LIKE :act';
            $params['act'] = '%' . addcslashes((string) $filters['action'], '%_\\') . '%';
        }
        if (($filters['actor'] ?? '') !== '') {
            $like = '%' . addcslashes((string) $filters['actor'], '%_\\') . '%';
            $clauses[] = '(u.username LIKE :u1 OR u.display_name LIKE :u2)';
            $params['u1'] = $like;
            $params['u2'] = $like;
        }
        if (!empty($filters['start']) && !empty($filters['end'])) {
            [$s, $e] = DateTimeHelper::wibRangeToUtc((string) $filters['start'], (string) $filters['end']);
            $clauses[] = 'a.created_at >= :s AND a.created_at < :e';
            $params['s'] = $s;
            $params['e'] = $e;
        }
        return [$clauses === [] ? '' : ' WHERE ' . implode(' AND ', $clauses), $params];
    }
}
