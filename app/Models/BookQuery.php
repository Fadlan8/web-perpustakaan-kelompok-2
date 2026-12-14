<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class BookQuery
{
    public function __construct(private Database $db)
    {
    }

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$whereSql, $params] = $this->buildWhere($filters);
        $countStmt = $this->db->connection()->prepare(
            'SELECT COUNT(*) FROM books b INNER JOIN categories c ON c.id = b.category_id' . $whereSql
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $offset = ($page - 1) * $perPage;
        $sql = 'SELECT b.id, b.category_id, b.book_code, b.title, b.author, b.publication_year, '
            . 'b.cover_path, b.total_stock, b.is_active, c.name AS category_name '
            . 'FROM books b INNER JOIN categories c ON c.id = b.category_id'
            . $whereSql . ' ORDER BY b.id DESC LIMIT :lim OFFSET :off';
        $stmt = $this->db->connection()->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->bindValue(':lim', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return ['items' => $stmt->fetchAll(), 'total' => $total];
    }

    public function listLatestActive(int $limit = 8): array
    {
        $sql = 'SELECT b.id, b.category_id, b.title, b.author, b.cover_path, b.total_stock, '
            . 'c.name AS category_name '
            . 'FROM books b INNER JOIN categories c ON c.id = b.category_id '
            . 'WHERE b.is_active = 1 AND c.is_active = 1 ORDER BY b.id DESC LIMIT :lim';
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function buildWhere(array $filters): array
    {
        $clauses = [];
        $params = [];
        if (!empty($filters['only_active'])) {
            $clauses[] = 'b.is_active = 1 AND c.is_active = 1';
        } elseif (($filters['status'] ?? '') === 'active') {
            $clauses[] = 'b.is_active = 1';
        } elseif (($filters['status'] ?? '') === 'inactive') {
            $clauses[] = 'b.is_active = 0';
        }
        if (!empty($filters['category_id'])) {
            $clauses[] = 'b.category_id = :cat';
            $params['cat'] = (int) $filters['category_id'];
        }
        if (($filters['q'] ?? '') !== '') {
            $like = '%' . addcslashes((string) $filters['q'], '%_\\') . '%';
            $clauses[] = '(b.title LIKE :q1 OR b.author LIKE :q2)';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        $whereSql = $clauses === [] ? '' : ' WHERE ' . implode(' AND ', $clauses);
        return [$whereSql, $params];
    }
}
