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
use App\Services\Book\BookStockService;
use App\Services\Member\MemberEligibilityService;
use App\Validators\ReasonValidator;

final class LoanApprovalService
{
    public function __construct(
        private Database $db,
        private Member $memberModel,
        private Book $bookModel,
        private Loan $loanModel,
        private BookStockService $stockService,
        private MemberEligibilityService $eligibility,
        private Notification $notificationModel,
        private AuditService $audit
    ) {
    }

    public function approve(int $adminId, int $loanId): void
    {
        $ref = $this->requireLoan($loanId);
        $now = DateTimeHelper::nowUtc();
        $this->db->transaction(function () use ($adminId, $loanId, $ref, $now): void {
            $member = $this->memberModel->findForUpdate((int) $ref['member_id']);
            $book = $this->bookModel->findForUpdate((int) $ref['book_id']);
            $loan = $this->loanModel->findForUpdate($loanId);
            if ($member === null || $book === null || $loan === null || (string) $loan['status'] !== 'pending') {
                throw new DomainException('Hanya pengajuan berstatus menunggu yang dapat disetujui.', 409);
            }
            if ((int) $book['is_active'] !== 1 || (int) $book['category_active'] !== 1) {
                throw new DomainException('Buku atau kategori sedang nonaktif.', 409);
            }
            $policy = $this->eligibility->assertCanRequestOrApprove($member, $now);
            if ($this->stockService->availableForBook($book, $now) <= 0) {
                throw new DomainException('Stok buku sudah habis dan tidak dapat direservasi.', 409);
            }
            $deadline = DateTimeHelper::addSecondsUtc($now, $policy['pickup_deadline_hours'] * 3600);
            $this->loanModel->updateState($loanId, [
                'status' => 'approved', 'approved_by' => $adminId, 'approved_at' => $now,
                'pickup_deadline' => $deadline, 'daily_fine_rate' => $policy['daily_fine_amount'],
                'loan_duration_days' => $policy['loan_duration_days'], 'updated_at' => $now,
            ]);
            $this->notify($ref, $loanId, 'approved', 'Pengajuan Disetujui', 'Ambil buku sebelum batas pengambilan.', $now);
            $this->audit->record($adminId, 'loan.approved', 'loan', $loanId, ['status' => 'pending'], ['status' => 'approved']);
        });
    }

    public function reject(int $adminId, int $loanId, string $reason): void
    {
        $reason = ReasonValidator::validate($reason, 'rejection_reason', 'Alasan penolakan');
        $ref = $this->requireLoan($loanId);
        $now = DateTimeHelper::nowUtc();
        $this->db->transaction(function () use ($adminId, $loanId, $ref, $reason, $now): void {
            $this->memberModel->findForUpdate((int) $ref['member_id']);
            $this->bookModel->findForUpdate((int) $ref['book_id']);
            $loan = $this->loanModel->findForUpdate($loanId);
            if ($loan === null || (string) $loan['status'] !== 'pending') {
                throw new DomainException('Hanya pengajuan berstatus menunggu yang dapat ditolak.', 409);
            }
            $this->loanModel->updateState($loanId, [
                'status' => 'rejected', 'approved_by' => $adminId, 'approved_at' => $now,
                'closed_at' => $now, 'rejection_reason' => $reason, 'updated_at' => $now,
            ]);
            $this->notify($ref, $loanId, 'rejected', 'Pengajuan Ditolak', 'Ditolak: ' . $reason, $now);
            $this->audit->record($adminId, 'loan.rejected', 'loan', $loanId, ['status' => 'pending'], ['status' => 'rejected']);
        });
    }

    private function requireLoan(int $loanId): array
    {
        $row = $this->loanModel->findById($loanId);
        if ($row === null) {
            throw new HttpException(404, 'Data peminjaman tidak ditemukan.');
        }
        return $row;
    }

    private function notify(array $ref, int $loanId, string $ev, string $title, string $msg, string $now): void
    {
        $this->notificationModel->insertIgnore(
            (int) $ref['member_user_id'], 'loan:' . $loanId . ':' . $ev, 'loan_' . $ev,
            $title, $msg, '/student/loans/' . $loanId, $now
        );
    }
}
