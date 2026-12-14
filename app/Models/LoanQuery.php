<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class LoanQuery
{
    public function __construct(private Database $db)
    {
    }

    public function paginate(array $filters, int $page, int $perPage, string $nowUtc): array
    {
        [$where, $params] = $this->buildWhere($filters, $nowUtc);
        $countStmt = $this->db->connection()->prepare(
            'SELECT COUNT(*) FROM loans l INNER JOIN books b ON b.id = l.book_id INNER JOIN members m ON m.id = l.member_id' . $where
        );
        $countStmt->execute($params);
        $sql = 'SELECT l.id, l.loan_code, l.status, l.requested_at, l.pickup_deadline, l.borrowed_at, l.due_at, '
            . 'l.closed_at, l.daily_fine_rate, b.id AS book_id, b.title AS book_title, m.id AS member_id, m.nim, '
            . 'm.full_name AS member_name FROM loans l INNER JOIN books b ON b.id = l.book_id '
            . 'INNER JOIN members m ON m.id = l.member_id' . $where . ' ORDER BY l.id DESC LIMIT :lim OFFSET :off';
        $stmt = $this->db->connection()->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':lim', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':off', ($page - 1) * $perPage, \PDO::PARAM_INT);
        $stmt->execute();
        return ['items' => $stmt->fetchAll(), 'total' => (int) $countStmt->fetchColumn()];
    }

    public function countPendingForMember(int $memberId): int
    {
        $stmt = $this->db->connection()->prepare("SELECT COUNT(*) FROM loans WHERE member_id = :mid AND status = 'pending'");
        $stmt->execute(['mid' => $memberId]);
        return (int) $stmt->fetchColumn();
    }

    public function findSoonestDueForMember(int $memberId): ?array
    {
        $stmt = $this->db->connection()->prepare(
            "SELECT l.id, l.loan_code, l.due_at, b.title AS book_title FROM loans l "
            . "INNER JOIN books b ON b.id = l.book_id WHERE l.member_id = :mid AND l.status = 'borrowed' "
            . 'ORDER BY l.due_at ASC LIMIT 1'
        );
        $stmt->execute(['mid' => $memberId]);
        return $stmt->fetch() ?: null;
    }

    public static function effectiveStatus(array $loan, string $nowUtc): string
    {
        $st = (string) $loan['status'];
        if ($st === 'approved' && !empty($loan['pickup_deadline']) && $loan['pickup_deadline'] <= $nowUtc) {
            return 'expired';
        }
        return ($st === 'borrowed' && !empty($loan['due_at']) && $loan['due_at'] < $nowUtc) ? 'overdue' : $st;
    }

    private function buildWhere(array $filters, string $nowUtc): array
    {
        $clauses = [];
        $params = [];
        if (!empty($filters['member_id'])) {
            $clauses[] = 'l.member_id = :mid';
            $params['mid'] = (int) $filters['member_id'];
        }
        $st = (string) ($filters['status'] ?? '');
        if ($st === 'overdue') {
            $clauses[] = "l.status = 'borrowed' AND l.due_at < :now_due";
            $params['now_due'] = $nowUtc;
        } elseif ($st === 'approved') {
            $clauses[] = "l.status = 'approved' AND l.pickup_deadline > :now_app";
            $params['now_app'] = $nowUtc;
        } elseif ($st === 'expired') {
            $clauses[] = "(l.status = 'expired' OR (l.status = 'approved' AND l.pickup_deadline <= :now_exp))";
            $params['now_exp'] = $nowUtc;
        } elseif (in_array($st, ['pending', 'rejected', 'borrowed', 'returned', 'cancelled'], true)) {
            $clauses[] = 'l.status = :st';
            $params['st'] = $st;
        }
        if (($filters['q'] ?? '') !== '') {
            $like = '%' . addcslashes((string) $filters['q'], '%_\\') . '%';
            $clauses[] = '(b.title LIKE :q1 OR m.full_name LIKE :q2 OR m.nim LIKE :q3 OR l.loan_code LIKE :q4)';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
        }
        if (!empty($filters['statuses']) && is_array($filters['statuses'])) {
            $ph = [];
            foreach (array_values($filters['statuses']) as $i => $val) {
                $ph[] = ':st_' . $i;
                $params['st_' . $i] = $val;
            }
            $clauses[] = 'l.status IN (' . implode(',', $ph) . ')';
        }
        return [$clauses === [] ? '' : ' WHERE ' . implode(' AND ', $clauses), $params];
    }
}
