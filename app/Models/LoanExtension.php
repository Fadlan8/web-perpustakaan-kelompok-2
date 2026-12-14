<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class LoanExtension
{
    public function __construct(private Database $db)
    {
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT e.id, e.loan_id, e.previous_due_at, e.new_due_at, e.reason, e.status, '
            . 'e.reviewed_by, e.reviewed_at, e.rejection_reason, e.created_at, '
            . 'l.loan_code, l.member_id, l.book_id, l.due_at, b.title AS book_title, m.user_id AS member_user_id '
            . 'FROM loan_extensions e INNER JOIN loans l ON l.id = e.loan_id '
            . 'INNER JOIN books b ON b.id = l.book_id INNER JOIN members m ON m.id = l.member_id '
            . 'WHERE e.id = :id LIMIT 1';
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findForUpdate(int $id): ?array
    {
        $stmt = $this->db->connection()->prepare(
            'SELECT id, loan_id, previous_due_at, new_due_at, reason, status FROM loan_extensions WHERE id = :id FOR UPDATE'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function countApprovedForLoan(int $loanId): int
    {
        $stmt = $this->db->connection()->prepare(
            "SELECT COUNT(*) FROM loan_extensions WHERE loan_id = :lid AND status = 'approved'"
        );
        $stmt->execute(['lid' => $loanId]);
        return (int) $stmt->fetchColumn();
    }

    public function hasPendingForLoan(int $loanId): bool
    {
        $stmt = $this->db->connection()->prepare(
            "SELECT id FROM loan_extensions WHERE loan_id = :lid AND status = 'pending' LIMIT 1"
        );
        $stmt->execute(['lid' => $loanId]);
        return $stmt->fetchColumn() !== false;
    }

    public function createPending(int $loanId, string $prevDue, string $reason, string $nowUtc): int
    {
        $this->db->connection()->prepare(
            "INSERT INTO loan_extensions (loan_id, previous_due_at, reason, status, created_at) "
            . "VALUES (:lid, :pd, :rs, 'pending', :ca)"
        )->execute(['lid' => $loanId, 'pd' => $prevDue, 'rs' => $reason, 'ca' => $nowUtc]);
        return (int) $this->db->connection()->lastInsertId();
    }

    public function approve(int $id, int $adminId, string $newDue, string $nowUtc): void
    {
        $this->db->connection()->prepare(
            "UPDATE loan_extensions SET status = 'approved', new_due_at = :nd, reviewed_by = :rb, "
            . 'reviewed_at = :ra WHERE id = :id'
        )->execute(['nd' => $newDue, 'rb' => $adminId, 'ra' => $nowUtc, 'id' => $id]);
    }

    public function reject(int $id, ?int $adminId, string $reason, string $nowUtc): void
        {
        $this->db->connection()->prepare(
            "UPDATE loan_extensions SET status = 'rejected', rejection_reason = :rr, "
            . 'reviewed_by = :rb, reviewed_at = :ra WHERE id = :id'
        )->execute(['rr' => $reason, 'rb' => $adminId, 'ra' => $nowUtc, 'id' => $id]);
    }

    public function rejectPendingForLoan(int $loanId, string $reason, string $nowUtc): void
    {
        $this->db->connection()->prepare(
            "UPDATE loan_extensions SET status = 'rejected', rejection_reason = :rr, "
            . "reviewed_by = NULL, reviewed_at = :ra WHERE loan_id = :lid AND status = 'pending'"
        )->execute(['rr' => $reason, 'ra' => $nowUtc, 'lid' => $loanId]);
    }

    public function listByLoan(int $loanId): array
    {
        $stmt = $this->db->connection()->prepare(
            'SELECT id, previous_due_at, new_due_at, reason, status, rejection_reason, reviewed_at, created_at '
            . 'FROM loan_extensions WHERE loan_id = :lid ORDER BY id DESC'
        );
        $stmt->execute(['lid' => $loanId]);
        return $stmt->fetchAll();
    }
}
