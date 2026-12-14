<?php

declare(strict_types=1);

namespace App\Services\Loan;

use App\Core\Database;
use App\Exceptions\DomainException;
use App\Exceptions\HttpException;
use App\Helpers\DateTimeHelper;
use App\Models\Book;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\LoanExtension;
use App\Models\Member;
use App\Models\Notification;
use App\Services\Audit\AuditService;
use App\Validators\ReasonValidator;

final class LoanExtensionReviewService
{
    public function __construct(
        private Database $db,
        private Member $memberModel,
        private Book $bookModel,
        private Loan $loanModel,
        private LoanExtension $extensionModel,
        private LibrarySetting $settingModel,
        private LoanExtensionService $extensionService,
        private Notification $notificationModel,
        private AuditService $audit
    ) {
    }

    public function approve(int $adminId, int $extId): void
    {
        $ref = $this->requireExtension($extId);
        $now = DateTimeHelper::nowUtc();
        $this->db->transaction(function () use ($adminId, $extId, $ref, $now): void {
            $member = $this->memberModel->findForUpdate((int) $ref['member_id']);
            $this->bookModel->findForUpdate((int) $ref['book_id']);
            $loan = $this->loanModel->findForUpdate((int) $ref['loan_id']);
            $ext = $this->extensionModel->findForUpdate($extId);
            if ($ext === null || (string) $ext['status'] !== 'pending') {
                throw new DomainException('Hanya perpanjangan berstatus menunggu yang dapat disetujui.', 409);
            }
            $policy = $this->settingModel->getPolicy();
            $this->extensionService->assertExtensible($member, $loan, $policy, $now);
            if ((string) $ext['previous_due_at'] !== (string) $loan['due_at']) {
                throw new DomainException('Batas jatuh tempo telah berubah; permintaan tidak lagi berlaku.', 409);
            }
            $newDue = DateTimeHelper::addSecondsUtc((string) $loan['due_at'], $policy['extension_duration_days'] * 86400);
            $this->extensionModel->approve($extId, $adminId, $newDue, $now);
            $this->loanModel->updateState((int) $loan['id'], ['due_at' => $newDue, 'updated_at' => $now]);
            $this->notify($ref, $extId, 'approved', 'Perpanjangan Disetujui', 'Jatuh tempo: ' . DateTimeHelper::toWib($newDue), $now);
            $this->audit->record($adminId, 'loan_extension.approved', 'loan_extension', $extId);
        });
    }

    public function reject(int $adminId, int $extId, string $reason): void
    {
        $reason = ReasonValidator::validate($reason, 'rejection_reason', 'Alasan penolakan');
        $ref = $this->requireExtension($extId);
        $now = DateTimeHelper::nowUtc();
        $this->db->transaction(function () use ($adminId, $extId, $ref, $reason, $now): void {
            $this->memberModel->findForUpdate((int) $ref['member_id']);
            $this->bookModel->findForUpdate((int) $ref['book_id']);
            $this->loanModel->findForUpdate((int) $ref['loan_id']);
            $ext = $this->extensionModel->findForUpdate($extId);
            if ($ext === null || (string) $ext['status'] !== 'pending') {
                throw new DomainException('Hanya perpanjangan berstatus menunggu yang dapat ditolak.', 409);
            }
            $this->extensionModel->reject($extId, $adminId, $reason, $now);
            $this->notify($ref, $extId, 'rejected', 'Perpanjangan Ditolak', 'Ditolak: ' . $reason, $now);
            $this->audit->record($adminId, 'loan_extension.rejected', 'loan_extension', $extId);
        });
    }

    private function requireExtension(int $extId): array
    {
        $row = $this->extensionModel->findById($extId);
        if ($row === null) {
            throw new HttpException(404, 'Pengajuan perpanjangan tidak ditemukan.');
        }
        return $row;
    }

    private function notify(array $ref, int $extId, string $ev, string $title, string $msg, string $now): void
    {
        $this->notificationModel->insertIgnore(
            (int) $ref['member_user_id'], 'ext:' . $extId . ':' . $ev, 'extension_' . $ev,
            $title, $msg, '/student/loans/' . (int) $ref['loan_id'], $now
        );
    }
}
