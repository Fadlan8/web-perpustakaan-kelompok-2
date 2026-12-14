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
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Book\BookStockService;
use App\Services\Member\MemberEligibilityService;

final class LoanRequestService
{
    public function __construct(
        private Database $db,
        private Member $memberModel,
        private Book $bookModel,
        private Loan $loanModel,
        private User $userModel,
        private BookStockService $stockService,
        private MemberEligibilityService $eligibility,
        private Notification $notificationModel,
        private AuditService $audit
    ) {
    }

    public function submit(int $userId, int $bookId): int
    {
        $memberRef = $this->memberModel->findByUserId($userId);
        if ($memberRef === null) {
            throw new HttpException(403, 'Profil anggota tidak ditemukan.');
        }
        $memberId = (int) $memberRef['id'];
        $now = DateTimeHelper::nowUtc();
        return (int) $this->db->transaction(function () use ($userId, $memberId, $bookId, $now): int {
            $member = $this->memberModel->findForUpdate($memberId);
            $book = $this->bookModel->findForUpdate($bookId);
            if ($member === null || $book === null) {
                throw new HttpException(404, 'Buku atau anggota tidak ditemukan.');
            }
            if ((int) $book['is_active'] !== 1 || (int) $book['category_active'] !== 1) {
                throw new DomainException('Buku saat ini tidak aktif untuk dipinjam.', 409);
            }
            $this->eligibility->assertCanRequestOrApprove($member, $now);
            if ($this->loanModel->hasOpenTitleForMember($memberId, $bookId, $now)) {
                throw new DomainException('Anda sudah memiliki pengajuan atau pinjaman aktif untuk judul ini.', 409);
            }
            if ($this->stockService->availableForBook($book, $now) <= 0) {
                throw new DomainException('Stok buku sedang tidak tersedia.', 409);
            }
            $code = $this->generateCode();
            $loanId = $this->loanModel->createPending($memberId, $bookId, $code, $now);
            $this->notifyAdmins($loanId, (string) $book['title'], (string) $member['nim'], $now);
            $this->audit->record($userId, 'loan.requested', 'loan', $loanId, null, ['book_id' => $bookId]);
            return $loanId;
        });
    }

    private function generateCode(): string
    {
        for ($i = 0; $i < 5; $i++) {
            $code = 'LN-' . strtoupper(bin2hex(random_bytes(3)));
            if (!$this->loanModel->existsByCode($code)) {
                return $code;
            }
        }
        return 'LN-' . strtoupper(bin2hex(random_bytes(5)));
    }

    private function notifyAdmins(int $loanId, string $title, string $nim, string $now): void
    {
        foreach ($this->userModel->listActiveAdminIds() as $adminId) {
            $this->notificationModel->insertIgnore(
                $adminId,
                'loan:' . $loanId . ':requested',
                'loan_requested',
                'Pengajuan Pinjaman Baru',
                sprintf('Mahasiswa NIM %s mengajukan buku "%s".', $nim, $title),
                '/admin/loans/' . $loanId,
                $now
            );
        }
    }
}
