<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Core\Database;
use App\Helpers\DateTimeHelper;

final class ReportService
{
    public function __construct(private Database $db)
    {
    }

    public function query(array $filters, ?int $page = null, int $perPage = 15): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $base = ' FROM loans l INNER JOIN books b ON b.id = l.book_id '
            . 'INNER JOIN categories c ON c.id = b.category_id INNER JOIN members m ON m.id = l.member_id' . $where;
        $cStmt = $this->db->connection()->prepare('SELECT COUNT(*)' . $base);
        $cStmt->execute($params);
        $total = (int) $cStmt->fetchColumn();
        $sql = 'SELECT l.id, l.loan_code, l.status, l.requested_at, l.pickup_deadline, l.borrowed_at, '
            . 'l.due_at, l.closed_at, b.title AS book_title, c.name AS category_name, '
            . 'm.nim, m.full_name AS member_name, '
            . '(SELECT COALESCE(SUM(f.amount), 0) FROM fines f WHERE f.loan_id = l.id) AS fine_total'
            . $base . ' ORDER BY l.id DESC';
        $sql .= $page !== null ? ' LIMIT :lim OFFSET :off' : ' LIMIT 2000';
        $stmt = $this->db->connection()->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        if ($page !== null) {
            $stmt->bindValue(':lim', $perPage, \PDO::PARAM_INT);
            $stmt->bindValue(':off', ($page - 1) * $perPage, \PDO::PARAM_INT);
        }
        $stmt->execute();
        return ['items' => $stmt->fetchAll(), 'total' => $total];
    }

    private function buildWhere(array $filters): array
    {
        $clauses = [];
        $params = [];
        $nowUtc = DateTimeHelper::nowUtc();
        if (!empty($filters['start']) && !empty($filters['end'])) {
            [$s, $e] = DateTimeHelper::wibRangeToUtc((string) $filters['start'], (string) $filters['end']);
            $clauses[] = 'l.requested_at >= :s AND l.requested_at < :e';
            $params['s'] = $s;
            $params['e'] = $e;
        }
        if (!empty($filters['category_id'])) {
            $clauses[] = 'b.category_id = :cid';
            $params['cid'] = (int) $filters['category_id'];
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
        return [$clauses === [] ? '' : ' WHERE ' . implode(' AND ', $clauses), $params];
    }
}
