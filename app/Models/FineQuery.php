<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class FineQuery
{
    public function __construct(private Database $db)
    {
    }

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $countSql = 'SELECT COUNT(*) FROM fines f INNER JOIN loans l ON l.id = f.loan_id '
            . 'INNER JOIN members m ON m.id = l.member_id INNER JOIN books b ON b.id = l.book_id' . $where;
        $cStmt = $this->db->connection()->prepare($countSql);
        $cStmt->execute($params);
        $total = (int) $cStmt->fetchColumn();
        $offset = ($page - 1) * $perPage;
        $sql = 'SELECT f.id, f.loan_id, f.type, f.amount, f.status, f.notes, f.paid_at, f.created_at, '
            . 'l.loan_code, b.title AS book_title, m.nim, m.full_name AS member_name, br.late_days '
            . 'FROM fines f INNER JOIN loans l ON l.id = f.loan_id '
            . 'INNER JOIN members m ON m.id = l.member_id '
            . 'INNER JOIN books b ON b.id = l.book_id '
            . 'LEFT JOIN book_returns br ON br.loan_id = l.id'
            . $where . ' ORDER BY f.id DESC LIMIT :lim OFFSET :off';
        $stmt = $this->db->connection()->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':lim', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return ['items' => $stmt->fetchAll(), 'total' => $total];
    }

    public function summaryMetrics(): array
    {
        $sql = "SELECT "
            . "COALESCE(SUM(CASE WHEN status = 'unpaid' THEN amount ELSE 0 END), 0) AS total_unpaid, "
            . "COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) AS total_paid, "
            . "SUM(CASE WHEN type = 'late' THEN 1 ELSE 0 END) AS late_cases "
            . 'FROM fines';
        $row = $this->db->connection()->query($sql)->fetch();
        return [
            'total_unpaid' => (int) ($row['total_unpaid'] ?? 0),
            'total_paid' => (int) ($row['total_paid'] ?? 0),
            'late_cases' => (int) ($row['late_cases'] ?? 0),
        ];
    }

    public function listActiveOverdueForMember(int $memberId, string $nowUtc): array
    {
        $sql = "SELECT l.id, l.loan_code, l.due_at, l.daily_fine_rate, l.status, b.title AS book_title "
            . "FROM loans l INNER JOIN books b ON b.id = l.book_id "
            . "WHERE l.member_id = :mid AND l.status = 'borrowed' AND l.due_at < :now_utc ORDER BY l.due_at ASC";
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute(['mid' => $memberId, 'now_utc' => $nowUtc]);
        return $stmt->fetchAll();
    }

    private function buildWhere(array $filters): array
    {
        $clauses = [];
        $params = [];
        if (!empty($filters['member_id'])) {
            $clauses[] = 'l.member_id = :mid';
            $params['mid'] = (int) $filters['member_id'];
        }
        $st = (string) ($filters['status'] ?? '');
        if (in_array($st, ['unpaid', 'paid'], true)) {
            $clauses[] = 'f.status = :st';
            $params['st'] = $st;
        }
        if (($filters['q'] ?? '') !== '') {
            $like = '%' . addcslashes((string) $filters['q'], '%_\\') . '%';
            $clauses[] = '(m.full_name LIKE :q1 OR m.nim LIKE :q2 OR b.title LIKE :q3 OR l.loan_code LIKE :q4)';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }
        return [$clauses === [] ? '' : ' WHERE ' . implode(' AND ', $clauses), $params];
    }
}
