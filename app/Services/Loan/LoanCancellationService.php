<?php

declare(strict_types=1);

namespace App\Services\Loan;

use App\Core\Database;
use App\Exceptions\DomainException;
use App\Exceptions\HttpException;
use App\Helpers\DateTimeHelper;
use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Notification;
use App\Services\Audit\AuditService;

final class LoanCancellationService
{
    public function __construct(
        private Database $db,
        private Member $memberModel,
        private Book $bookModel,
        private Loan $loanModel,
        private Notification $notificationModel,
        private AuditService $audit
    ) {
    }

    public function cancel(int $actorId, string $role, ?int $actorMemberId, int $loanId): void
    {
        $scopeMemberId = $role === 'student' ? (int) $actorMemberId : null;
        $ref = $this->loanModel->findById($loanId, $scopeMemberId);
        if ($ref === null) {
            throw new HttpException(404, 'Data peminjaman tidak ditemukan.');
        }
        $now = DateTimeHelper::nowUtc();
        $expired = (bool) $this->db->transaction(function () use ($actorId, $loanId, $ref, $now): bool {
            $this->memberModel->findForUpdate((int) $ref['member_id']);
            $this->bookModel->findForUpdate((int) $ref['book_id']);
            $loan = $this->loanModel->findForUpdate($loanId);
            if ($loan === null) {
                throw new HttpException(404, 'Data peminjaman tidak ditemukan.');
            }
            $st = (string) $loan['status'];
            if ($st === 'approved' && $now >= (string) $loan['pickup_deadline']) {
                $this->loanModel->updateState($loanId, [
                    'status' => 'expired', 'closed_at' => (string) $loan['pickup_deadline'], 'updated_at' => $now,
                ]);
                $this->audit->record(null, 'loan.expired', 'loan', $loanId, ['status' => 'approved'], ['status' => 'expired']);
                return true;
            }
            if (!in_array($st, ['pending', 'approved'], true)) {
                throw new DomainException('Peminjaman pada status ini tidak dapat dibatalkan.', 409);
            }
            $this->loanModel->updateState($loanId, ['status' => 'cancelled', 'closed_at' => $now, 'updated_at' => $now]);
            $this->notificationModel->insertIgnore(
                (int) $ref['member_user_id'],
                'loan:' . $loanId . ':cancelled',
                'loan_cancelled',
                'Pengajuan Dibatalkan',
                'Pengajuan buku "' . $ref['book_title'] . '" telah dibatalkan.',
                '/student/requests',
                $now
            );
            $this->audit->record($actorId, 'loan.cancelled', 'loan', $loanId, ['status' => $st], ['status' => 'cancelled']);
            return false;
        });
        if ($expired) {
            throw new DomainException('Reservasi sudah kedaluwarsa dan tidak dapat dibatalkan.', 409);
        }
    }
}
