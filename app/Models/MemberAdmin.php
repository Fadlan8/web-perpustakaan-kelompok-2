<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class MemberAdmin
{
    public function __construct(private Database $db)
    {
    }

    public function updateAdmin(int $memberId, int $userId, array $data, string $nowUtc): void
    {
        $sqlM = 'UPDATE members SET study_program_id = :sp, nim = :nim, full_name = :fn, '
            . 'address = :addr, phone = :ph, updated_at = :ua WHERE id = :id';
        $this->db->connection()->prepare($sqlM)->execute([
            'sp' => $data['study_program_id'],
            'nim' => $data['nim'],
            'fn' => $data['full_name'],
            'addr' => $data['address'],
            'ph' => $data['phone'],
            'ua' => $nowUtc,
            'id' => $memberId,
        ]);
        $this->db->connection()->prepare(
            'UPDATE users SET display_name = :dn, updated_at = :ua WHERE id = :uid'
        )->execute(['dn' => $data['full_name'], 'ua' => $nowUtc, 'uid' => $userId]);
    }

    public function updateSelfProfile(int $memberId, int $userId, string $name, string $addr, string $phone, string $nowUtc): void
    {
        $this->db->connection()->prepare(
            'UPDATE members SET full_name = :fn, address = :addr, phone = :ph, updated_at = :ua WHERE id = :id'
        )->execute(['fn' => $name, 'addr' => $addr, 'ph' => $phone, 'ua' => $nowUtc, 'id' => $memberId]);
        $this->db->connection()->prepare(
            'UPDATE users SET display_name = :dn, updated_at = :ua WHERE id = :uid'
        )->execute(['dn' => $name, 'ua' => $nowUtc, 'uid' => $userId]);
    }

    public function updateVerification(
        int $userId,
        string $status,
        int $adminId,
        ?string $reason,
        bool $bumpSession,
        string $nowUtc
    ): void {
        $sql = 'UPDATE users SET status = :st, verified_by = :vb, verified_at = :va, '
            . 'rejection_reason = :rr, updated_at = :ua'
            . ($bumpSession ? ', session_version = session_version + 1' : '')
            . ' WHERE id = :uid';
        $this->db->connection()->prepare($sql)->execute([
            'st' => $status,
            'vb' => $adminId,
            'va' => $nowUtc,
            'rr' => $reason,
            'ua' => $nowUtc,
            'uid' => $userId,
        ]);
    }

    public function updateStatus(int $userId, string $status, string $nowUtc): void
    {
        $sql = 'UPDATE users SET status = :st, session_version = session_version + 1, updated_at = :ua '
            . 'WHERE id = :uid';
        $this->db->connection()->prepare($sql)->execute([
            'st' => $status, 'ua' => $nowUtc, 'uid' => $userId,
        ]);
    }

    public function deleteIfUnused(int $memberId, int $userId): bool
    {
        $checks = [
            'SELECT id FROM loans WHERE member_id = :id LIMIT 1',
            'SELECT id FROM audit_logs WHERE actor_id = :id LIMIT 1',
        ];
        $stmtLoan = $this->db->connection()->prepare($checks[0]);
        $stmtLoan->execute(['id' => $memberId]);
        if ($stmtLoan->fetchColumn() !== false) {
            return false;
        }
        $stmtAudit = $this->db->connection()->prepare($checks[1]);
        $stmtAudit->execute(['id' => $userId]);
        if ($stmtAudit->fetchColumn() !== false) {
            return false;
        }
        $this->db->connection()->prepare('DELETE FROM notifications WHERE user_id = :uid')->execute(['uid' => $userId]);
        $this->db->connection()->prepare('DELETE FROM members WHERE id = :id')->execute(['id' => $memberId]);
        $this->db->connection()->prepare('DELETE FROM users WHERE id = :uid')->execute(['uid' => $userId]);
        return true;
    }
}
