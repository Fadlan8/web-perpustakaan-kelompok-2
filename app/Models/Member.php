<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Member
{
    private const COLS = 'm.id, m.user_id, m.study_program_id, m.nim, m.full_name, m.address, m.phone, '
        . 'm.created_at, m.updated_at';

    public function __construct(private Database $db)
    {
    }

    public function findByUserId(int $userId): ?array
    {
        $sql = 'SELECT ' . self::COLS . ', sp.code AS program_code, sp.name AS program_name '
            . 'FROM members m INNER JOIN study_programs sp ON sp.id = m.study_program_id '
            . 'WHERE m.user_id = :uid LIMIT 1';
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT ' . self::COLS . ', u.username, u.status AS user_status, u.role, u.verified_at, '
            . 'u.rejection_reason, u.last_login_at, u.must_change_password, '
            . 'sp.code AS program_code, sp.name AS program_name '
            . 'FROM members m '
            . 'INNER JOIN users u ON u.id = m.user_id '
            . 'INNER JOIN study_programs sp ON sp.id = m.study_program_id '
            . 'WHERE m.id = :id LIMIT 1';
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findForUpdate(int $id): ?array
    {
        $sql = 'SELECT m.id, m.user_id, m.study_program_id, m.nim, m.full_name, '
            . 'u.status AS user_status, u.role '
            . 'FROM members m INNER JOIN users u ON u.id = m.user_id WHERE m.id = :id FOR UPDATE';
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function existsByNim(string $nim, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM members WHERE nim = :nim';
        $params = ['nim' => $nim];
        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        $stmt = $this->db->connection()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO members (user_id, study_program_id, nim, full_name, address, phone, '
            . 'created_at, updated_at) VALUES (:user_id, :study_program_id, :nim, :full_name, '
            . ':address, :phone, :created_at, :updated_at)';
        $this->db->connection()->prepare($sql)->execute([
            'user_id' => $data['user_id'],
            'study_program_id' => $data['study_program_id'],
            'nim' => $data['nim'],
            'full_name' => $data['full_name'],
            'address' => $data['address'],
            'phone' => $data['phone'],
            'created_at' => $data['created_at'],
            'updated_at' => $data['updated_at'],
        ]);
        return (int) $this->db->connection()->lastInsertId();
    }
}
