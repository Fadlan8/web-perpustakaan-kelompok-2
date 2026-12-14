<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class MemberQuery
{
    public function __construct(private Database $db)
    {
    }

    public function paginate(string $search, string $status, int $page, int $perPage, string $nowUtc): array
    {
        [$whereSql, $params] = $this->buildWhere($search, $status);
        $countSql = 'SELECT COUNT(*) FROM members m '
            . 'INNER JOIN users u ON u.id = m.user_id '
            . 'INNER JOIN study_programs sp ON sp.id = m.study_program_id' . $whereSql;
        $countStmt = $this->db->connection()->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $offset = ($page - 1) * $perPage;
        $sql = 'SELECT m.id, m.user_id, m.nim, m.full_name, m.phone, sp.code AS program_code, '
            . 'sp.name AS program_name, u.username, u.status AS user_status, '
            . "(SELECT COUNT(*) FROM loans l WHERE l.member_id = m.id AND (l.status = 'borrowed' "
            . "OR (l.status = 'approved' AND l.pickup_deadline > :now_utc))) AS active_loans "
            . 'FROM members m INNER JOIN users u ON u.id = m.user_id '
            . 'INNER JOIN study_programs sp ON sp.id = m.study_program_id'
            . $whereSql . ' ORDER BY m.id DESC LIMIT :lim OFFSET :off';
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->bindValue(':now_utc', $nowUtc);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->bindValue(':lim', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return ['items' => $stmt->fetchAll(), 'total' => $total];
    }

    private function buildWhere(string $search, string $status): array
    {
        $clauses = ["u.role = 'student'"];
        $params = [];
        if (in_array($status, ['pending', 'active', 'rejected', 'inactive'], true)) {
            $clauses[] = 'u.status = :st';
            $params['st'] = $status;
        }
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $clauses[] = '(m.nim LIKE :q1 OR m.full_name LIKE :q2 OR sp.name LIKE :q3 OR sp.code LIKE :q4)';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }
        return [' WHERE ' . implode(' AND ', $clauses), $params];
    }
}
