<?php

declare(strict_types=1);

namespace App\Services\Member;

use App\Core\Database;
use App\Core\Validator;
use App\Exceptions\DomainException;
use App\Exceptions\HttpException;
use App\Exceptions\ValidationException;
use App\Helpers\DateTimeHelper;
use App\Models\Member;
use App\Models\MemberAdmin;
use App\Models\Notification;
use App\Services\Audit\AuditService;

final class VerificationService
{
    public function __construct(
        private Database $db,
        private Member $memberModel,
        private MemberAdmin $memberAdmin,
        private Notification $notificationModel,
        private AuditService $audit
    ) {
    }

    public function approve(int $adminId, int $memberId): void
    {
        $now = DateTimeHelper::nowUtc();
        $this->db->transaction(function () use ($adminId, $memberId, $now): void {
            $m = $this->lockMember($memberId);
            if (!in_array((string) $m['user_status'], ['pending', 'rejected'], true)) {
                throw new DomainException('Status akun tidak dapat disetujui dari kondisi saat ini.', 409);
            }
            $this->memberAdmin->updateVerification((int) $m['user_id'], 'active', $adminId, null, false, $now);
            $this->notify($m['user_id'], 'member:approved:', 'member_approved', 'Akun Disetujui', 'Akun aktif.', '/student/catalog', $now);
            $this->audit->record($adminId, 'member.approved', 'member', $memberId, ['status' => $m['user_status']], ['status' => 'active']);
        });
    }

    public function reject(int $adminId, int $memberId, string $reason): void
    {
        $reason = trim($reason);
        $v = new Validator();
        $v->required('rejection_reason', $reason, 'Alasan penolakan');
        $v->maxLen('rejection_reason', $reason, 500, 'Alasan penolakan');
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        $now = DateTimeHelper::nowUtc();
        $this->db->transaction(function () use ($adminId, $memberId, $reason, $now): void {
            $m = $this->lockMember($memberId);
            if ((string) $m['user_status'] !== 'pending') {
                throw new DomainException('Hanya akun berstatus menunggu yang dapat ditolak.', 409);
            }
            $this->memberAdmin->updateVerification((int) $m['user_id'], 'rejected', $adminId, $reason, true, $now);
            $this->notify($m['user_id'], 'member:rejected:', 'member_rejected', 'Ditolak', 'Alasan: ' . $reason, '/account-status', $now);
            $this->audit->record($adminId, 'member.rejected', 'member', $memberId, ['status' => 'pending'], ['status' => 'rejected']);
        });
    }

    public function toggleStatus(int $adminId, int $memberId): string
    {
        $now = DateTimeHelper::nowUtc();
        return (string) $this->db->transaction(function () use ($adminId, $memberId, $now): string {
            $m = $this->lockMember($memberId);
            $current = (string) $m['user_status'];
            if (!in_array($current, ['active', 'inactive'], true)) {
                throw new DomainException('Status hanya dapat dialihkan antara aktif dan nonaktif.', 409);
            }
            $next = $current === 'active' ? 'inactive' : 'active';
            $this->memberAdmin->updateStatus((int) $m['user_id'], $next, $now);
            $this->audit->record($adminId, 'member.status_changed', 'member', $memberId, ['status' => $current], ['status' => $next]);
            return $next;
        });
    }

    private function lockMember(int $memberId): array
    {
        $m = $this->memberModel->findForUpdate($memberId);
        if ($m === null || (string) $m['role'] !== 'student') {
            throw new HttpException(404, 'Anggota tidak ditemukan.');
        }
        return $m;
    }

    private function notify(mixed $uid, string $prefix, string $type, string $title, string $msg, string $path, string $now): void
    {
        $this->notificationModel->insertIgnore((int) $uid, $prefix . (int) $uid . ':' . $now, $type, $title, $msg, $path, $now);
    }
}
