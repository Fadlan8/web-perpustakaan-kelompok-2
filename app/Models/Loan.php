<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Loan
{
    private const SELECT_DETAIL = 'l.id, l.loan_code, l.member_id, l.book_id, l.status, l.requested_at, '
        . 'l.approved_by, l.approved_at, l.pickup_deadline, l.borrowed_at, l.due_at, l.closed_at, '
        . 'l.daily_fine_rate, l.loan_duration_days, l.rejection_reason, l.updated_at, '
        . 'b.book_code, b.title AS book_title, b.author AS book_author, b.cover_path, '
        . 'm.nim, m.full_name AS member_name, m.user_id AS member_user_id';

    public function __construct(private Database $db)
    {
    }

    public function findById(int $id, ?int $memberId = null): ?array
    {
        $sql = 'SELECT ' . self::SELECT_DETAIL . ' FROM loans l '
            . 'INNER JOIN books b ON b.id = l.book_id INNER JOIN members m ON m.id = l.member_id '
            . 'WHERE l.id = :id' . ($memberId !== null ? ' AND l.member_id = :mid' : '') . ' LIMIT 1';
        $params = $memberId !== null ? ['id' => $id, 'mid' => $memberId] : ['id' => $id];
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findForUpdate(int $id): ?array
    {
        $stmt = $this->db->connection()->prepare(
            'SELECT id, loan_code, member_id, book_id, status, pickup_deadline, borrowed_at, due_at, '
            . 'daily_fine_rate, loan_duration_days FROM loans WHERE id = :id FOR UPDATE'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function countEffectiveActiveForMember(int $memberId, string $nowUtc): int
    {
        $stmt = $this->db->connection()->prepare(
            "SELECT COUNT(*) FROM loans WHERE member_id = :mid "
            . "AND (status = 'borrowed' OR (status = 'approved' AND pickup_deadline > :now_utc))"
        );
        $stmt->execute(['mid' => $memberId, 'now_utc' => $nowUtc]);
        return (int) $stmt->fetchColumn();
    }

    public function hasOpenTitleForMember(int $memberId, int $bookId, string $nowUtc): bool
    {
        $stmt = $this->db->connection()->prepare(
            "SELECT id FROM loans WHERE member_id = :mid AND book_id = :bid "
            . "AND (status IN ('pending', 'borrowed') OR (status = 'approved' AND pickup_deadline > :now_utc)) LIMIT 1"
        );
        $stmt->execute(['mid' => $memberId, 'bid' => $bookId, 'now_utc' => $nowUtc]);
        return $stmt->fetchColumn() !== false;
    }

    public function createPending(int $memberId, int $bookId, string $loanCode, string $nowUtc): int
    {
        $this->db->connection()->prepare(
            "INSERT INTO loans (loan_code, member_id, book_id, status, requested_at, updated_at) "
            . "VALUES (:lc, :mid, :bid, 'pending', :ra, :ua)"
        )->execute(['lc' => $loanCode, 'mid' => $memberId, 'bid' => $bookId, 'ra' => $nowUtc, 'ua' => $nowUtc]);
        return (int) $this->db->connection()->lastInsertId();
    }

    public function existsByCode(string $code): bool
    {
        $stmt = $this->db->connection()->prepare('SELECT id FROM loans WHERE loan_code = :c LIMIT 1');
        $stmt->execute(['c' => $code]);
        return $stmt->fetchColumn() !== false;
    }

    public function updateState(int $id, array $fields): void
    {
        $sets = array_map(static fn (string $c): string => $c . ' = :' . $c, array_keys($fields));
        $fields['id'] = $id;
        $this->db->connection()->prepare('UPDATE loans SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($fields);
    }

    public function listExpirableIds(string $nowUtc, int $limit = 20): array
    {
        $stmt = $this->db->connection()->prepare(
            "SELECT id FROM loans WHERE status = 'approved' AND pickup_deadline <= :now_utc "
            . 'ORDER BY pickup_deadline ASC, id ASC LIMIT :lim'
        );
        $stmt->bindValue(':now_utc', $nowUtc);
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }
}
