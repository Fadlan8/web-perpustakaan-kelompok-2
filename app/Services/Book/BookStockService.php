<?php

declare(strict_types=1);

namespace App\Services\Book;

use App\Core\Database;
use App\Exceptions\DomainException;
use PDO;

final class BookStockService
{
    public function __construct(private Database $db)
    {
    }

    public function countsForBook(int $bookId, string $nowUtc): array
    {
        $sql = "SELECT "
            . "SUM(CASE WHEN status = 'approved' AND pickup_deadline > :now_utc THEN 1 ELSE 0 END) AS reserved, "
            . "SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) AS borrowed "
            . "FROM loans WHERE book_id = :bid AND status IN ('approved', 'borrowed')";
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute(['now_utc' => $nowUtc, 'bid' => $bookId]);
        $row = $stmt->fetch();
        return [
            'reserved' => (int) ($row['reserved'] ?? 0),
            'borrowed' => (int) ($row['borrowed'] ?? 0),
        ];
    }

    public function availableForBook(array $book, string $nowUtc): int
    {
        $counts = $this->countsForBook((int) $book['id'], $nowUtc);
        $avail = (int) $book['total_stock'] - $counts['reserved'] - $counts['borrowed'];
        return max(0, $avail);
    }

    public function attachAvailability(array $books, string $nowUtc): array
    {
        if ($books === []) {
            return [];
        }
        $ids = array_values(array_unique(array_map(static fn (array $b): int => (int) $b['id'], $books)));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT book_id, "
            . "SUM(CASE WHEN status = 'approved' AND pickup_deadline > ? THEN 1 ELSE 0 END) AS reserved, "
            . "SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) AS borrowed "
            . "FROM loans WHERE book_id IN ($placeholders) AND status IN ('approved', 'borrowed') GROUP BY book_id";
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute(array_merge([$nowUtc], $ids));
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[(int) $row['book_id']] = [
                'reserved' => (int) $row['reserved'],
                'borrowed' => (int) $row['borrowed'],
            ];
        }
        foreach ($books as &$book) {
            $c = $map[(int) $book['id']] ?? ['reserved' => 0, 'borrowed' => 0];
            $book['reserved_stock'] = $c['reserved'];
            $book['borrowed_stock'] = $c['borrowed'];
            $book['available_stock'] = max(0, (int) $book['total_stock'] - $c['reserved'] - $c['borrowed']);
        }
        return $books;
    }

    public function assertStockReductionAllowed(int $bookId, int $newTotal, string $nowUtc): void
    {
        $counts = $this->countsForBook($bookId, $nowUtc);
        $committed = $counts['reserved'] + $counts['borrowed'];
        if ($newTotal < $committed) {
            throw new DomainException(
                sprintf('Total stok tidak boleh kurang dari %d eksemplar yang sedang dipesan/dipinjam.', $committed),
                422
            );
        }
    }
}
