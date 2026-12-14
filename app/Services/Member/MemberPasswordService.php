<?php

declare(strict_types=1);

namespace App\Services\Member;

use App\Core\Database;
use App\Exceptions\HttpException;
use App\Helpers\DateTimeHelper;
use App\Models\Member;
use App\Models\Notification;
use App\Models\User;
use App\Services\Audit\AuditService;
use Throwable;

final class MemberPasswordService
{
    public function __construct(
        private Database $db,
        private Member $memberModel,
        private User $userModel,
        private Notification $notificationModel,
        private AuditService $audit
    ) {
    }

    public function resetTemporary(int $adminId, int $memberId): string
    {
        $tempPassword = bin2hex(random_bytes(8));
        $hash = password_hash($tempPassword, PASSWORD_DEFAULT);
        $now = DateTimeHelper::nowUtc();
        $this->db->beginTransaction();
        try {
            $m = $this->memberModel->findForUpdate($memberId);
            if ($m === null || (string) $m['role'] !== 'student') {
                throw new HttpException(404, 'Anggota tidak ditemukan.');
            }
            $this->userModel->updatePassword((int) $m['user_id'], $hash, 1, $now);
            $this->notificationModel->insertIgnore(
                (int) $m['user_id'],
                'member:password_reset:' . (int) $m['user_id'] . ':' . $now,
                'password_reset',
                'Kata Sandi Direset Admin',
                'Kata sandi sementara telah dibuat oleh admin. Segera masuk dan ubah kata sandi dalam 24 jam.',
                '/change-password',
                $now
            );
            $this->audit->record($adminId, 'member.password_reset', 'member', $memberId);
            $this->db->commit();
            return $tempPassword;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
