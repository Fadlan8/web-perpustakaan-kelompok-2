<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Book
{
    private const COLS = 'b.id, b.category_id, b.book_code, b.title, b.author, b.publisher, b.isbn, '
        . 'b.publication_year, b.description, b.cover_path, b.total_stock, b.is_active, b.created_at, b.updated_at';

    public function __construct(private Database $db)
    {
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT ' . self::COLS . ', c.name AS category_name, c.is_active AS category_active '
            . 'FROM books b INNER JOIN categories c ON c.id = b.category_id WHERE b.id = :id LIMIT 1';
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findForUpdate(int $id): ?array
    {
        $sql = 'SELECT ' . self::COLS . ', c.is_active AS category_active '
            . 'FROM books b INNER JOIN categories c ON c.id = b.category_id WHERE b.id = :id FOR UPDATE';
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO books (category_id, book_code, title, author, publisher, isbn, '
            . 'publication_year, description, cover_path, total_stock, is_active, created_at, updated_at) '
            . 'VALUES (:category_id, :book_code, :title, :author, :publisher, :isbn, '
            . ':publication_year, :description, :cover_path, :total_stock, 1, :created_at, :updated_at)';
        $this->db->connection()->prepare($sql)->execute($data);
        return (int) $this->db->connection()->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $sql = 'UPDATE books SET category_id = :category_id, title = :title, author = :author, '
            . 'publisher = :publisher, isbn = :isbn, publication_year = :publication_year, '
            . 'description = :description, cover_path = :cover_path, total_stock = :total_stock, '
            . 'updated_at = :updated_at WHERE id = :id';
        $this->db->connection()->prepare($sql)->execute($data);
    }

    public function setActive(int $id, int $isActive, string $nowUtc): void
    {
        $this->db->connection()->prepare(
            'UPDATE books SET is_active = :a, updated_at = :ua WHERE id = :id'
        )->execute(['a' => $isActive, 'ua' => $nowUtc, 'id' => $id]);
    }

    public function adjustStock(int $id, int $delta, string $nowUtc): void
    {
        $this->db->connection()->prepare(
            'UPDATE books SET total_stock = total_stock + :delta, updated_at = :ua WHERE id = :id'
        )->execute(['delta' => $delta, 'ua' => $nowUtc, 'id' => $id]);
    }

    public function deleteIfUnused(int $id): bool
    {
        $stmt = $this->db->connection()->prepare('SELECT id FROM loans WHERE book_id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        if ($stmt->fetchColumn() !== false) {
            return false;
        }
        $this->db->connection()->prepare('DELETE FROM books WHERE id = :id')->execute(['id' => $id]);
        return true;
    }

    public function existsByCode(string $code): bool
    {
        $stmt = $this->db->connection()->prepare('SELECT id FROM books WHERE book_code = :c LIMIT 1');
        $stmt->execute(['c' => $code]);
        return $stmt->fetchColumn() !== false;
    }
}
