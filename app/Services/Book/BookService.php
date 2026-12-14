<?php

declare(strict_types=1);

namespace App\Services\Book;

use App\Core\Database;
use App\Exceptions\HttpException;
use App\Helpers\DateTimeHelper;
use App\Models\Book;
use App\Services\Audit\AuditService;
use App\Validators\BookValidator;
use Throwable;

final class BookService
{
    public function __construct(
        private Database $db,
        private Book $bookModel,
        private BookStockService $stockService,
        private CoverUploadService $coverService,
        private BookLifecycleService $lifecycle,
        private BookValidator $validator,
        private AuditService $audit
    ) {
    }

    public function create(int $actorId, array $input, ?array $coverFile): int
    {
        $data = $this->validator->validate($input);
        $newCover = $this->coverService->store($coverFile);
        $now = DateTimeHelper::nowUtc();
        try {
            return (int) $this->db->transaction(function () use ($actorId, $data, $newCover, $now): int {
                $data['book_code'] = $this->generateCode();
                $data['cover_path'] = $newCover;
                $data['created_at'] = $now;
                $data['updated_at'] = $now;
                $id = $this->bookModel->create($data);
                $this->audit->record($actorId, 'book.created', 'book', $id, null, [
                    'book_code' => $data['book_code'], 'total_stock' => $data['total_stock'],
                ]);
                return $id;
            });
        } catch (Throwable $e) {
            $this->lifecycle->safeDeleteCover($newCover);
            throw $e;
        }
    }

    public function update(int $actorId, int $id, array $input, ?array $coverFile): void
    {
        $existing = $this->bookModel->findById($id);
        if ($existing === null) {
            throw new HttpException(404, 'Buku tidak ditemukan.');
        }
        $data = $this->validator->validate($input, (int) $existing['category_id']);
        $newCover = $this->coverService->store($coverFile);
        $oldCover = $existing['cover_path'] ?? null;
        $now = DateTimeHelper::nowUtc();
        try {
            $this->db->transaction(function () use ($actorId, $id, $data, $newCover, $oldCover, $now): void {
                $locked = $this->bookModel->findForUpdate($id);
                if ($locked === null) {
                    throw new HttpException(404, 'Buku tidak ditemukan.');
                }
                $this->stockService->assertStockReductionAllowed($id, $data['total_stock'], $now);
                $data['cover_path'] = $newCover ?? $oldCover;
                $data['updated_at'] = $now;
                $this->bookModel->update($id, $data);
                $this->audit->record($actorId, 'book.updated', 'book', $id, [
                    'total_stock' => (int) $locked['total_stock'],
                ], ['total_stock' => $data['total_stock']]);
            });
        } catch (Throwable $e) {
            $this->lifecycle->safeDeleteCover($newCover);
            throw $e;
        }
        if ($newCover !== null && is_string($oldCover) && $oldCover !== '') {
            $this->lifecycle->safeDeleteCover($oldCover);
        }
    }

    private function generateCode(): string
    {
        for ($i = 0; $i < 5; $i++) {
            $code = 'BK-' . strtoupper(bin2hex(random_bytes(3)));
            if (!$this->bookModel->existsByCode($code)) {
                return $code;
            }
        }
        return 'BK-' . strtoupper(bin2hex(random_bytes(5)));
    }
}
