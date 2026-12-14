<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Core\Database;
use App\Helpers\DateTimeHelper;
use App\Models\Member;
use App\Models\Notification;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Validators\RegisterValidator;
use Throwable;

final class RegisterService
{
    public function __construct(
        private Database $db,
        private User $userModel,
        private Member $memberModel,
        private Notification $notificationModel,
        private RegisterValidator $validator,
        private AuditService $audit
    ) {
    }

    public function register(array $input): void
    {
        $data = $this->validator->validate($input);
        $nowUtc = DateTimeHelper::nowUtc();
        $this->db->beginTransaction();
        try {
            $userId = $this->userModel->create([
                'username' => $data['username'],
                'display_name' => $data['full_name'],
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                'role' => 'student',
                'status' => 'pending',
                'must_change_password' => 0,
                'password_changed_at' => $nowUtc,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ]);
            $memberId = $this->memberModel->create([
                'user_id' => $userId,
                'study_program_id' => $data['study_program_id'],
                'nim' => $data['nim'],
                'full_name' => $data['full_name'],
                'address' => $data['address'],
                'phone' => $data['phone'],
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ]);
            $this->notifyAdmins($userId, $data['nim'], $nowUtc);
            $this->audit->record($userId, 'auth.register.success', 'member', $memberId, null, [
                'program_id' => $data['study_program_id'],
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function notifyAdmins(int $userId, string $nim, string $nowUtc): void
    {
        foreach ($this->userModel->listActiveAdminIds() as $adminId) {
            $this->notificationModel->insertIgnore(
                $adminId,
                'member:registered:' . $userId,
                'member_registered',
                'Pendaftaran Anggota Baru',
                'Pendaftaran mahasiswa baru dengan NIM ' . $nim . ' menunggu verifikasi.',
                '/admin/members?status=pending',
                $nowUtc
            );
        }
    }
}
