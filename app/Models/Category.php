<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Category
{
    public function __construct(private Database $db)
    {
    }

    public function listActive(): array
    {
        $stmt = $this->db->connection()->prepare(
            'SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name ASC, id ASC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function listAll(string $search = ''): array
    {
        $sql = 'SELECT c.id, c.name, c.description, c.is_active, c.created_at, '
            . '(SELECT COUNT(*) FROM books b WHERE b.category_id = c.id) AS book_count '
            . 'FROM categories c';
        $params = [];
        if ($search !== '') {
            $sql .= ' WHERE c.name LIKE :q';
            $params['q'] = '%' . addcslashes($search, '%_\\') . '%';
        }
        $stmt = $this->db->connection()->prepare($sql . ' ORDER BY c.name ASC, c.id ASC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->connection()->prepare(
            'SELECT id, name, description, is_active, created_at, updated_at FROM categories WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function existsByName(string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM categories WHERE name = :n' . ($excludeId !== null ? ' AND id != :id' : '');
        $params = ['n' => $name];
        if ($excludeId !== null) {
            $params['id'] = $excludeId;
        }
        $stmt = $this->db->connection()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    public function create(string $name, ?string $description, string $nowUtc): int
    {
        $this->db->connection()->prepare(
            'INSERT INTO categories (name, description, is_active, created_at, updated_at) VALUES (:n, :d, 1, :ca, :ua)'
        )->execute(['n' => $name, 'd' => $description, 'ca' => $nowUtc, 'ua' => $nowUtc]);
        return (int) $this->db->connection()->lastInsertId();
    }

    public function update(int $id, string $name, ?string $description, string $nowUtc): void
    {
        $this->db->connection()->prepare(
            'UPDATE categories SET name = :n, description = :d, updated_at = :ua WHERE id = :id'
        )->execute(['n' => $name, 'd' => $description, 'ua' => $nowUtc, 'id' => $id]);
    }

    public function countActiveBooks(int $id): int
    {
        $stmt = $this->db->connection()->prepare('SELECT COUNT(*) FROM books WHERE category_id = :id AND is_active = 1');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    public function setActive(int $id, int $isActive, string $nowUtc): void
    {
        $this->db->connection()->prepare('UPDATE categories SET is_active = :a, updated_at = :ua WHERE id = :id')
            ->execute(['a' => $isActive, 'ua' => $nowUtc, 'id' => $id]);
    }

    public function deleteIfUnused(int $id): bool
    {
        $stmt = $this->db->connection()->prepare('SELECT id FROM books WHERE category_id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        if ($stmt->fetchColumn() !== false) {
            return false;
        }
        $this->db->connection()->prepare('DELETE FROM categories WHERE id = :id')->execute(['id' => $id]);
        return true;
    }
}
