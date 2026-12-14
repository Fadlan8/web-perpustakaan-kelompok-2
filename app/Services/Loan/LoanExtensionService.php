<?php

declare(strict_types=1);

namespace App\Services\Loan;

use App\Core\Database;
use App\Core\Validator;
use App\Exceptions\DomainException;
use App\Exceptions\HttpException;
use App\Exceptions\ValidationException;
use App\Helpers\DateTimeHelper;
use App\Models\Book;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\LoanExtension;
use App\Models\Member;
use App\Models\Notification;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Member\MemberEligibilityService;

final class LoanExtensionService
{
    public function __construct(
        private Database $db,
        private Member $memberModel,
        private Book $bookModel,
        private Loan $loanModel,
        private LoanExtension $extensionModel,
        private User $userModel,
        private LibrarySetting $settingModel,
        private MemberEligibilityService $eligibility,
        private Notification $notificationModel,
        private AuditService $audit
    ) {
    }

    public function request(int $userId, int $loanId, string $reason): int
    {
        $reason = trim($reason);
        $v = new Validator();
        $v->required('reason', $reason, 'Alasan perpanjangan');
        $v->maxLen('reason', $reason, 500, 'Alasan perpanjangan');
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        $memberRef = $this->memberModel->findByUserId($userId);
        if ($memberRef === null) {
            throw new HttpException(403, 'Profil anggota tidak ditemukan.');
        }
        $ref = $this->loanModel->findById($loanId, (int) $memberRef['id']);
        if ($ref === null) {
            throw new HttpException(404, 'Data pinjaman tidak ditemukan.');
        }
        $now = DateTimeHelper::nowUtc();
        return (int) $this->db->transaction(function () use ($userId, $loanId, $ref, $reason, $now): int {
            $member = $this->memberModel->findForUpdate((int) $ref['member_id']);
            $this->bookModel->findForUpdate((int) $ref['book_id']);
            $loan = $this->loanModel->findForUpdate($loanId);
            $policy = $this->settingModel->getPolicy();
            $this->assertExtensible($member, $loan, $policy, $now);
            if ($this->extensionModel->hasPendingForLoan($loanId)) {
                throw new DomainException('Masih terdapat pengajuan perpanjangan yang menunggu persetujuan.', 409);
            }
            $extId = $this->extensionModel->createPending($loanId, (string) $loan['due_at'], $reason, $now);
            foreach ($this->userModel->listActiveAdminIds() as $aid) {
                $this->notificationModel->insertIgnore(
                    $aid, 'ext:' . $extId . ':requested', 'extension_requested',
                    'Pengajuan Perpanjangan', 'Permintaan perpanjangan ' . $ref['loan_code'] . '.', '/admin/extensions', $now
                );
            }
            $this->audit->record($userId, 'loan_extension.requested', 'loan_extension', $extId, null, ['loan_id' => $loanId]);
            return $extId;
        });
    }

    public function assertExtensible(?array $member, ?array $loan, array $policy, string $now): void
    {
        if ($member === null || $loan === null || (string) $loan['status'] !== 'borrowed') {
            throw new DomainException('Perpanjangan hanya berlaku untuk pinjaman aktif.', 409);
        }
        $this->eligibility->assertCanPickup($member);
        if ($now > (string) $loan['due_at']) {
            throw new DomainException('Pinjaman sudah melewati jatuh tempo dan tidak dapat diperpanjang.', 409);
        }
        if ($this->extensionModel->countApprovedForLoan((int) $loan['id']) >= $policy['max_loan_extensions']) {
            throw new DomainException('Batas maksimal perpanjangan untuk pinjaman ini telah tercapai.', 409);
        }
    }
}
