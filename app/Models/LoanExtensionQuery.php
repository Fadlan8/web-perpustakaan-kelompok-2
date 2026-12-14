<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class LoanExtensionQuery
{
    public function __construct(private Database $db)
    {
    }

    public function paginate(string $tab, int $page, int $perPage): array
    {
        $where = $tab === 'reviewed' ? " WHERE e.status IN ('approved', 'rejected')" : " WHERE e.status = 'pending'";
        $total = (int) $this->db->connection()->query('SELECT COUNT(*) FROM loan_extensions e' . $where)->fetchColumn();
        $offset = ($page - 1) * $perPage;
        $sql = 'SELECT e.id, e.loan_id, e.previous_due_at, e.new_due_at, e.reason, e.status, '
            . 'e.rejection_reason, e.created_at, l.loan_code, l.due_at, b.title AS book_title, '
            . 'm.nim, m.full_name AS member_name '
            . 'FROM loan_extensions e INNER JOIN loans l ON l.id = e.loan_id '
            . 'INNER JOIN books b ON b.id = l.book_id INNER JOIN members m ON m.id = l.member_id'
            . $where . ' ORDER BY e.id DESC LIMIT :lim OFFSET :off';
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->bindValue(':lim', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return ['items' => $stmt->fetchAll(), 'total' => $total];
    }
}
