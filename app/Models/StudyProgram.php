<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class StudyProgram
{
    public function __construct(private Database $db)
    {
    }

    public function listActive(): array
    {
        $stmt = $this->db->connection()->prepare(
            'SELECT id, code, name FROM study_programs WHERE is_active = 1 ORDER BY name ASC, id ASC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->connection()->prepare(
            'SELECT id, code, name, is_active, created_at, updated_at FROM study_programs WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function existsByColumn(string $column, string $value, ?int $excludeId = null): bool
    {
        $col = $column === 'code' ? 'code' : 'name';
        $sql = 'SELECT id FROM study_programs WHERE ' . $col . ' = :v';
        $params = ['v' => $value];
        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        $stmt = $this->db->connection()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    public function listAll(string $search = ''): array
    {
        $sql = 'SELECT sp.id, sp.code, sp.name, sp.is_active, sp.created_at, '
            . '(SELECT COUNT(*) FROM members m WHERE m.study_program_id = sp.id) AS member_count '
            . 'FROM study_programs sp';
        $params = [];
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $sql .= ' WHERE sp.code LIKE :q1 OR sp.name LIKE :q2';
            $params = ['q1' => $like, 'q2' => $like];
        }
        $stmt = $this->db->connection()->prepare($sql . ' ORDER BY sp.name ASC, sp.id ASC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function create(string $code, string $name, string $nowUtc): int
    {
        $sql = 'INSERT INTO study_programs (code, name, is_active, created_at, updated_at) '
            . 'VALUES (:code, :name, 1, :ca, :ua)';
        $this->db->connection()->prepare($sql)->execute([
            'code' => $code, 'name' => $name, 'ca' => $nowUtc, 'ua' => $nowUtc,
        ]);
        return (int) $this->db->connection()->lastInsertId();
    }

    public function update(int $id, string $code, string $name, string $nowUtc): void
    {
        $this->db->connection()->prepare(
            'UPDATE study_programs SET code = :c, name = :n, updated_at = :ua WHERE id = :id'
        )->execute(['c' => $code, 'n' => $name, 'ua' => $nowUtc, 'id' => $id]);
    }

    public function setActive(int $id, int $isActive, string $nowUtc): void
    {
        $this->db->connection()->prepare(
            'UPDATE study_programs SET is_active = :a, updated_at = :ua WHERE id = :id'
        )->execute(['a' => $isActive, 'ua' => $nowUtc, 'id' => $id]);
    }

    public function deleteIfUnused(int $id): bool
    {
        $stmt = $this->db->connection()->prepare('SELECT id FROM members WHERE study_program_id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        if ($stmt->fetchColumn() !== false) {
            return false;
        }
        $this->db->connection()->prepare('DELETE FROM study_programs WHERE id = :id')->execute(['id' => $id]);
        return true;
    }
}
