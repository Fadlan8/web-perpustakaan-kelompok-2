<?php

declare(strict_types=1);

namespace App\Services\Book;

use App\Core\Database;
use App\Exceptions\DomainException;
use App\Exceptions\HttpException;
use App\Helpers\DateTimeHelper;
use App\Helpers\Logger;
use App\Models\Book;
use App\Services\Audit\AuditService;
use Throwable;

final class BookLifecycleService
{
    public function __construct(
        private Database $db,
        private Book $bookModel,
        private CoverUploadService $coverService,
        private AuditService $audit,
        private Logger $logger
    ) {
    }

    public function toggleStatus(int $actorId, int $id): int
    {
        $existing = $this->bookModel->findById($id);
        if ($existing === null) {
            throw new HttpException(404, 'Buku tidak ditemukan.');
        }
        $next = (int) $existing['is_active'] === 1 ? 0 : 1;
        return (int) $this->db->transaction(function () use ($actorId, $id, $existing, $next): int {
            $this->bookModel->setActive($id, $next, DateTimeHelper::nowUtc());
            $this->audit->record(
                $actorId,
                'book.status_changed',
                'book',
                $id,
                ['is_active' => (int) $existing['is_active']],
                ['is_active' => $next]
            );
            return $next;
        });
    }

    public function delete(int $actorId, int $id): void
    {
        $existing = $this->bookModel->findById($id);
        if ($existing === null) {
            throw new HttpException(404, 'Buku tidak ditemukan.');
        }
        $this->db->transaction(function () use ($actorId, $id, $existing): void {
            if (!$this->bookModel->deleteIfUnused($id)) {
                throw new DomainException('Buku memiliki riwayat peminjaman. Gunakan nonaktifkan sebagai gantinya.', 409);
            }
            $this->audit->record($actorId, 'book.deleted', 'book', $id, ['book_code' => $existing['book_code']], null);
        });
        $this->safeDeleteCover($existing['cover_path'] ?? null);
    }

    public function safeDeleteCover(?string $filename): void
    {
        try {
            $this->coverService->deleteFile($filename);
        } catch (Throwable $e) {
            $this->logger->error('Cover cleanup failed: ' . $e->getMessage());
        }
    }
}
