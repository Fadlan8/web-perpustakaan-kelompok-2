<?php

declare(strict_types=1);

namespace App\Services\Member;

use App\Core\Database;
use App\Exceptions\DomainException;
use App\Exceptions\HttpException;
use App\Helpers\DateTimeHelper;
use App\Models\StudyProgram;
use App\Services\Audit\AuditService;
use App\Validators\StudyProgramValidator;

final class StudyProgramService
{
    public function __construct(
        private Database $db,
        private StudyProgram $programModel,
        private StudyProgramValidator $validator,
        private AuditService $audit
    ) {
    }

    public function create(int $actorId, string $code, string $name): int
    {
        $clean = $this->validator->validate($code, $name);
        return (int) $this->db->transaction(function () use ($actorId, $clean): int {
            $id = $this->programModel->create($clean['code'], $clean['name'], DateTimeHelper::nowUtc());
            $this->audit->record($actorId, 'study_program.created', 'study_program', $id, null, $clean);
            return $id;
        });
    }

    public function update(int $actorId, int $id, string $code, string $name): void
    {
        $existing = $this->requireProgram($id);
        $clean = $this->validator->validate($code, $name, $id);
        $this->db->transaction(function () use ($actorId, $id, $existing, $clean): void {
            $this->programModel->update($id, $clean['code'], $clean['name'], DateTimeHelper::nowUtc());
            $this->audit->record(
                $actorId,
                'study_program.updated',
                'study_program',
                $id,
                ['code' => $existing['code'], 'name' => $existing['name']],
                $clean
            );
        });
    }

    public function toggleStatus(int $actorId, int $id): int
    {
        $existing = $this->requireProgram($id);
        $next = (int) $existing['is_active'] === 1 ? 0 : 1;
        return (int) $this->db->transaction(function () use ($actorId, $id, $existing, $next): int {
            $this->programModel->setActive($id, $next, DateTimeHelper::nowUtc());
            $this->audit->record(
                $actorId,
                'study_program.status_changed',
                'study_program',
                $id,
                ['is_active' => (int) $existing['is_active']],
                ['is_active' => $next]
            );
            return $next;
        });
    }

    public function delete(int $actorId, int $id): void
    {
        $existing = $this->requireProgram($id);
        $this->db->transaction(function () use ($actorId, $id, $existing): void {
            if (!$this->programModel->deleteIfUnused($id)) {
                throw new DomainException('Program studi sudah memiliki anggota dan tidak dapat dihapus.', 409);
            }
            $this->audit->record(
                $actorId,
                'study_program.deleted',
                'study_program',
                $id,
                ['code' => $existing['code']],
                null
            );
        });
    }

    private function requireProgram(int $id): array
    {
        $row = $this->programModel->findById($id);
        if ($row === null) {
            throw new HttpException(404, 'Program studi tidak ditemukan.');
        }
        return $row;
    }
}
