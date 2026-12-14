<?php

declare(strict_types=1);

namespace App\Services\Book;

use App\Core\Database;
use App\Exceptions\DomainException;
use App\Exceptions\HttpException;
use App\Helpers\DateTimeHelper;
use App\Models\Category;
use App\Services\Audit\AuditService;
use App\Validators\CategoryValidator;

final class CategoryService
{
    public function __construct(
        private Database $db,
        private Category $categoryModel,
        private CategoryValidator $validator,
        private AuditService $audit
    ) {
    }

    public function create(int $actorId, string $name, string $description): int
    {
        $clean = $this->validator->validate($name, $description);
        return (int) $this->db->transaction(function () use ($actorId, $clean): int {
            $id = $this->categoryModel->create($clean['name'], $clean['description'], DateTimeHelper::nowUtc());
            $this->audit->record($actorId, 'category.created', 'category', $id, null, ['name' => $clean['name']]);
            return $id;
        });
    }

    public function update(int $actorId, int $id, string $name, string $description): void
    {
        $existing = $this->requireCategory($id);
        $clean = $this->validator->validate($name, $description, $id);
        $this->db->transaction(function () use ($actorId, $id, $existing, $clean): void {
            $this->categoryModel->update($id, $clean['name'], $clean['description'], DateTimeHelper::nowUtc());
            $this->audit->record(
                $actorId,
                'category.updated',
                'category',
                $id,
                ['name' => $existing['name']],
                ['name' => $clean['name']]
            );
        });
    }

    public function toggleStatus(int $actorId, int $id): int
    {
        $existing = $this->requireCategory($id);
        $next = (int) $existing['is_active'] === 1 ? 0 : 1;
        if ($next === 0 && $this->categoryModel->countActiveBooks($id) > 0) {
            throw new DomainException('Kategori tidak dapat dinonaktifkan karena masih memiliki buku aktif.', 409);
        }
        return (int) $this->db->transaction(function () use ($actorId, $id, $existing, $next): int {
            $this->categoryModel->setActive($id, $next, DateTimeHelper::nowUtc());
            $this->audit->record(
                $actorId,
                'category.status_changed',
                'category',
                $id,
                ['is_active' => (int) $existing['is_active']],
                ['is_active' => $next]
            );
            return $next;
        });
    }

    public function delete(int $actorId, int $id): void
    {
        $existing = $this->requireCategory($id);
        $this->db->transaction(function () use ($actorId, $id, $existing): void {
            if (!$this->categoryModel->deleteIfUnused($id)) {
                throw new DomainException('Kategori sudah digunakan oleh data buku dan tidak dapat dihapus.', 409);
            }
            $this->audit->record($actorId, 'category.deleted', 'category', $id, ['name' => $existing['name']], null);
        });
    }

    private function requireCategory(int $id): array
    {
        $row = $this->categoryModel->findById($id);
        if ($row === null) {
            throw new HttpException(404, 'Kategori tidak ditemukan.');
        }
        return $row;
    }
}
