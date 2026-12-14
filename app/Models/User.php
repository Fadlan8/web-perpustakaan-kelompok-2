<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    private const COLS = 'id, username, display_name, password_hash, role, status, verified_by, '
        . 'verified_at, rejection_reason, last_login_at, session_version, must_change_password, '
        . 'password_changed_at, created_at, updated_at';

    public function __construct(private Database $db)
    {
    }

    public function findById(int $id): ?array
    {
        return $this->fetchOne('SELECT ' . self::COLS . ' FROM users WHERE id = :v LIMIT 1', ['v' => $id]);
    }

    public function findByUsername(string $username): ?array
    {
        return $this->fetchOne('SELECT ' . self::COLS . ' FROM users WHERE username = :v LIMIT 1', ['v' => $username]);
    }

    public function existsByUsername(string $username, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM users WHERE username = :u' . ($excludeId !== null ? ' AND id != :id' : '');
        $params = ['u' => $username];
        if ($excludeId !== null) {
            $params['id'] = $excludeId;
        }
        $stmt = $this->db->connection()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO users (username, display_name, password_hash, role, status, '
            . 'session_version, must_change_password, password_changed_at, created_at, updated_at) '
            . 'VALUES (:username, :display_name, :password_hash, :role, :status, '
            . '1, :must_change_password, :password_changed_at, :created_at, :updated_at)';
        $this->db->connection()->prepare($sql)->execute([
            'username' => $data['username'], 'display_name' => $data['display_name'],
            'password_hash' => $data['password_hash'], 'role' => $data['role'], 'status' => $data['status'],
            'must_change_password' => $data['must_change_password'],
            'password_changed_at' => $data['password_changed_at'],
            'created_at' => $data['created_at'], 'updated_at' => $data['updated_at'],
        ]);
        return (int) $this->db->connection()->lastInsertId();
    }

    public function updateLastLogin(int $id, string $nowUtc): void
    {
        $this->db->connection()->prepare('UPDATE users SET last_login_at = :la, updated_at = :ua WHERE id = :id')
            ->execute(['la' => $nowUtc, 'ua' => $nowUtc, 'id' => $id]);
    }

    public function updatePassword(int $id, string $hash, int $mustChange, string $nowUtc): int
    {
        $sql = 'UPDATE users SET password_hash = :h, must_change_password = :mc, '
            . 'password_changed_at = :pc, session_version = session_version + 1, updated_at = :ua WHERE id = :id';
        $this->db->connection()->prepare($sql)->execute([
            'h' => $hash, 'mc' => $mustChange, 'pc' => $nowUtc, 'ua' => $nowUtc, 'id' => $id,
        ]);
        $stmt = $this->db->connection()->prepare('SELECT session_version FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    public function rehashPassword(int $id, string $hash): void
    {
        $this->db->connection()->prepare('UPDATE users SET password_hash = :h WHERE id = :id')
            ->execute(['h' => $hash, 'id' => $id]);
    }

    public function listActiveAdminIds(): array
    {
        $stmt = $this->db->connection()->prepare(
            "SELECT id FROM users WHERE role = 'admin' AND status = 'active' ORDER BY id ASC"
        );
        $stmt->execute();
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    private function fetchOne(string $sql, array $params): ?array
    {
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }
}
