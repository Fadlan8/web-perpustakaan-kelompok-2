<?php

declare(strict_types=1);

namespace App\Services\Loan;

use App\Core\Database;
use App\Helpers\DateTimeHelper;
use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Notification;
use App\Services\Audit\AuditService;

final class LoanExpiryService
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

    public function expireBatch(int $limit = 20): int
    {
        $now = DateTimeHelper::nowUtc();
        $ids = $this->loanModel->listExpirableIds($now, $limit);
        $count = 0;
        foreach ($ids as $loanId) {
            if ($this->expireSingle($loanId, $now)) {
                $count++;
            }
        }
        return $count;
    }

    public function expireSingle(int $loanId, string $nowUtc): bool
    {
        $row = $this->loanModel->findById($loanId);
        if ($row === null || (string) $row['status'] !== 'approved') {
            return false;
        }
        return (bool) $this->db->transaction(function () use ($row, $loanId, $nowUtc): bool {
            $this->memberModel->findForUpdate((int) $row['member_id']);
            $this->bookModel->findForUpdate((int) $row['book_id']);
            $loan = $this->loanModel->findForUpdate($loanId);
            if ($loan === null || (string) $loan['status'] !== 'approved') {
                return false;
            }
            if ((string) $loan['pickup_deadline'] > $nowUtc) {
                return false;
            }
            $this->loanModel->updateState($loanId, [
                'status' => 'expired',
                'closed_at' => (string) $loan['pickup_deadline'],
                'updated_at' => $nowUtc,
            ]);
            $this->notificationModel->insertIgnore(
                (int) $row['member_user_id'],
                'loan:' . $loanId . ':expired',
                'loan_expired',
                'Reservasi Kedaluwarsa',
                'Batas pengambilan buku "' . $row['book_title'] . '" telah habis.',
                '/student/requests',
                $nowUtc
            );
            $this->audit->record(null, 'loan.expired', 'loan', $loanId, ['status' => 'approved'], ['status' => 'expired']);
            return true;
        });
    }
}
