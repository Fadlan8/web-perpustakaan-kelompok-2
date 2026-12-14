<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Fine
{
    public function __construct(private Database $db)
    {
    }

    public function hasUnpaidForMember(int $memberId): bool
    {
        $sql = "SELECT f.id FROM fines f INNER JOIN loans l ON l.id = f.loan_id "
            . "WHERE l.member_id = :mid AND f.status = 'unpaid' LIMIT 1";
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute(['mid' => $memberId]);
        return $stmt->fetchColumn() !== false;
    }

    public function sumUnpaidForMember(int $memberId): int
    {
        $sql = "SELECT COALESCE(SUM(f.amount), 0) FROM fines f "
            . "INNER JOIN loans l ON l.id = f.loan_id WHERE l.member_id = :mid AND f.status = 'unpaid'";
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute(['mid' => $memberId]);
        return (int) $stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO fines (loan_id, type, amount, status, notes, created_at) '
            . "VALUES (:loan_id, :type, :amount, 'unpaid', :notes, :created_at)";
        $this->db->connection()->prepare($sql)->execute($data);
        return (int) $this->db->connection()->lastInsertId();
    }

    public function findById(int $id, ?int $memberId = null): ?array
    {
        $sql = 'SELECT f.id, f.loan_id, f.type, f.amount, f.status, f.notes, f.paid_at, '
            . 'f.received_by, f.created_at, l.loan_code, l.member_id, l.book_id, '
            . 'b.title AS book_title, m.nim, m.full_name AS member_name, u.display_name AS receiver_name, '
            . 'br.late_days '
            . 'FROM fines f INNER JOIN loans l ON l.id = f.loan_id '
            . 'INNER JOIN books b ON b.id = l.book_id '
            . 'INNER JOIN members m ON m.id = l.member_id '
            . 'LEFT JOIN users u ON u.id = f.received_by '
            . 'LEFT JOIN book_returns br ON br.loan_id = l.id '
            . 'WHERE f.id = :id' . ($memberId !== null ? ' AND l.member_id = :mid' : '') . ' LIMIT 1';
        $params = ['id' => $id];
        if ($memberId !== null) {
            $params['mid'] = $memberId;
        }
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findForUpdate(int $id): ?array
    {
        $sql = 'SELECT f.id, f.loan_id, f.type, f.amount, f.status, l.member_id, m.user_id '
            . 'FROM fines f INNER JOIN loans l ON l.id = f.loan_id '
            . 'INNER JOIN members m ON m.id = l.member_id WHERE f.id = :id FOR UPDATE';
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function markPaid(int $id, int $adminId, string $paidAt): void
    {
        $this->db->connection()->prepare(
            "UPDATE fines SET status = 'paid', paid_at = :pa, received_by = :rb WHERE id = :id"
        )->execute(['pa' => $paidAt, 'rb' => $adminId, 'id' => $id]);
    }

    public function listByLoan(int $loanId): array
    {
        $stmt = $this->db->connection()->prepare(
            'SELECT id, loan_id, type, amount, status, notes, paid_at, created_at '
            . 'FROM fines WHERE loan_id = :lid ORDER BY id ASC'
        );
        $stmt->execute(['lid' => $loanId]);
        return $stmt->fetchAll();
    }
}
