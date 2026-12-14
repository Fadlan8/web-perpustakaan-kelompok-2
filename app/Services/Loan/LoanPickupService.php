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
use App\Services\Member\MemberEligibilityService;

final class LoanPickupService
{
    public function __construct(
        private Database $db,
        private Member $memberModel,
        private Book $bookModel,
        private Loan $loanModel,
        private MemberEligibilityService $eligibility,
        private Notification $notificationModel,
        private AuditService $audit
    ) {
    }

    public function confirm(int $adminId, int $loanId): void
    {
        $ref = $this->loanModel->findById($loanId);
        if ($ref === null) {
            throw new HttpException(404, 'Data peminjaman tidak ditemukan.');
        }
        $now = DateTimeHelper::nowUtc();
        $expired = (bool) $this->db->transaction(function () use ($adminId, $loanId, $ref, $now): bool {
            $member = $this->memberModel->findForUpdate((int) $ref['member_id']);
            $this->bookModel->findForUpdate((int) $ref['book_id']);
            $loan = $this->loanModel->findForUpdate($loanId);
            if ($member === null || $loan === null || (string) $loan['status'] !== 'approved') {
                throw new DomainException('Pengambilan hanya dapat dilakukan untuk reservasi yang disetujui.', 409);
            }
            if ($now >= (string) $loan['pickup_deadline']) {
                $this->loanModel->updateState($loanId, [
                    'status' => 'expired',
                    'closed_at' => (string) $loan['pickup_deadline'],
                    'updated_at' => $now,
                ]);
                $this->notificationModel->insertIgnore(
                    (int) $ref['member_user_id'],
                    'loan:' . $loanId . ':expired',
                    'loan_expired',
                    'Reservasi Kedaluwarsa',
                    'Batas pengambilan buku "' . $ref['book_title'] . '" telah habis.',
                    '/student/requests',
                    $now
                );
                $this->audit->record(null, 'loan.expired', 'loan', $loanId, ['status' => 'approved'], ['status' => 'expired']);
                return true;
            }
            $this->eligibility->assertCanPickup($member);
            $days = max(1, (int) ($loan['loan_duration_days'] ?? 3));
            $dueAt = DateTimeHelper::addSecondsUtc($now, $days * 86400);
            $this->loanModel->updateState($loanId, [
                'status' => 'borrowed',
                'borrowed_at' => $now,
                'due_at' => $dueAt,
                'updated_at' => $now,
            ]);
            $this->notificationModel->insertIgnore(
                (int) $ref['member_user_id'],
                'loan:' . $loanId . ':borrowed',
                'loan_borrowed',
                'Buku Diambil',
                'Buku "' . $ref['book_title'] . '" telah diserahkan. Jatuh tempo pada ' . DateTimeHelper::toWib($dueAt) . '.',
                '/student/loans/' . $loanId,
                $now
            );
            $this->audit->record($adminId, 'loan.picked_up', 'loan', $loanId, ['status' => 'approved'], ['status' => 'borrowed']);
            return false;
        });
        if ($expired) {
            throw new DomainException('Reservasi telah kedaluwarsa karena melewati batas pengambilan.', 409);
        }
    }
}
