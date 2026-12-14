<?php

declare(strict_types=1);

namespace App\Services\Member;

use App\Core\Database;
use App\Exceptions\DomainException;
use App\Exceptions\HttpException;
use App\Helpers\DateTimeHelper;
use App\Models\Member;
use App\Models\MemberAdmin;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Validators\MemberValidator;

final class MemberService
{
    public function __construct(
        private Database $db,
        private User $userModel,
        private Member $memberModel,
        private MemberAdmin $memberAdmin,
        private MemberValidator $validator,
        private AuditService $audit
    ) {
    }

    public function createByAdmin(int $adminId, array $input): array
    {
        $data = $this->validator->validateAdminCreate($input);
        $tempPass = bin2hex(random_bytes(8));
        $now = DateTimeHelper::nowUtc();
        return (array) $this->db->transaction(function () use ($adminId, $data, $tempPass, $now): array {
            $userId = $this->userModel->create([
                'username' => $data['username'],
                'display_name' => $data['full_name'],
                'password_hash' => password_hash($tempPass, PASSWORD_DEFAULT),
                'role' => 'student',
                'status' => 'pending',
                'must_change_password' => 1,
                'password_changed_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $memberId = $this->memberModel->create([
                'user_id' => $userId,
                'study_program_id' => $data['study_program_id'],
                'nim' => $data['nim'],
                'full_name' => $data['full_name'],
                'address' => $data['address'],
                'phone' => $data['phone'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->audit->record($adminId, 'member.created_by_admin', 'member', $memberId, null, [
                'study_program_id' => $data['study_program_id'],
            ]);
            return ['member_id' => $memberId, 'temp_password' => $tempPass];
        });
    }

    public function updateByAdmin(int $adminId, int $memberId, array $input): void
    {
        $existing = $this->requireMember($memberId);
        $data = $this->validator->validateAdminUpdate($input, $memberId, (int) $existing['study_program_id']);
        $now = DateTimeHelper::nowUtc();
        $this->db->transaction(function () use ($adminId, $memberId, $data, $now): void {
            $locked = $this->memberModel->findForUpdate($memberId);
            if ($locked === null) {
                throw new HttpException(404, 'Anggota tidak ditemukan.');
            }
            $this->memberAdmin->updateAdmin($memberId, (int) $locked['user_id'], $data, $now);
            $this->audit->record($adminId, 'member.updated', 'member', $memberId, [
                'study_program_id' => (int) $locked['study_program_id'],
            ], ['study_program_id' => $data['study_program_id']]);
        });
    }

    public function deleteUnused(int $adminId, int $memberId): void
    {
        $existing = $this->requireMember($memberId);
        $this->db->transaction(function () use ($adminId, $memberId, $existing): void {
            if (!$this->memberAdmin->deleteIfUnused($memberId, (int) $existing['user_id'])) {
                throw new DomainException('Anggota memiliki riwayat transaksi/aktivitas. Gunakan nonaktifkan.', 409);
            }
            $this->audit->record($adminId, 'member.deleted', 'member', $memberId, ['nim' => $existing['nim']], null);
        });
    }

    private function requireMember(int $memberId): array
    {
        $row = $this->memberModel->findById($memberId);
        if ($row === null) {
            throw new HttpException(404, 'Anggota tidak ditemukan.');
        }
        return $row;
    }
}
