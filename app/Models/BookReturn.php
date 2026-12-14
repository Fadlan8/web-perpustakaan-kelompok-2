<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class BookReturn
{
    public function __construct(private Database $db)
    {
    }

    public function findByLoanId(int $loanId): ?array
    {
        $sql = 'SELECT br.id, br.loan_id, br.received_by, br.book_condition, br.is_circulatable, '
            . 'br.late_days, br.condition_notes, br.returned_at, u.display_name AS receiver_name '
            . 'FROM book_returns br INNER JOIN users u ON u.id = br.received_by '
            . 'WHERE br.loan_id = :lid LIMIT 1';
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute(['lid' => $loanId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO book_returns (loan_id, received_by, book_condition, is_circulatable, '
            . 'late_days, condition_notes, returned_at) '
            . 'VALUES (:loan_id, :received_by, :book_condition, :is_circulatable, '
            . ':late_days, :condition_notes, :returned_at)';
        $this->db->connection()->prepare($sql)->execute($data);
        return (int) $this->db->connection()->lastInsertId();
    }
}
