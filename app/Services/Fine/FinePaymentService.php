<?php

declare(strict_types=1);

namespace App\Services\Fine;

use App\Core\Database;
use App\Exceptions\DomainException;
use App\Exceptions\HttpException;
use App\Helpers\DateTimeHelper;
use App\Helpers\FormatHelper;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Notification;
use App\Services\Audit\AuditService;

final class FinePaymentService
{
    public function __construct(
        private Database $db,
        private Member $memberModel,
        private Loan $loanModel,
        private Fine $fineModel,
        private Notification $notificationModel,
        private AuditService $audit
    ) {
    }

    public function pay(int $adminId, int $fineId): void
    {
        $ref = $this->fineModel->findById($fineId);
        if ($ref === null) {
            throw new HttpException(404, 'Data tagihan denda tidak ditemukan.');
        }
        $now = DateTimeHelper::nowUtc();
        $this->db->transaction(function () use ($adminId, $fineId, $ref, $now): void {
            $this->memberModel->findForUpdate((int) $ref['member_id']);
            $this->loanModel->findForUpdate((int) $ref['loan_id']);
            $fine = $this->fineModel->findForUpdate($fineId);
            if ($fine === null || (string) $fine['status'] !== 'unpaid') {
                throw new DomainException('Tagihan denda sudah lunas atau tidak valid.', 409);
            }
            $this->fineModel->markPaid($fineId, $adminId, $now);
            $this->notificationModel->insertIgnore(
                (int) $fine['user_id'],
                'fine:' . $fineId . ':paid',
                'fine_paid',
                'Denda Lunas',
                'Pembayaran tunai denda sebesar ' . FormatHelper::rupiah((int) $fine['amount']) . ' telah diterima.',
                '/student/fines/' . $fineId,
                $now
            );
            $this->audit->record(
                $adminId,
                'fine.paid',
                'fine',
                $fineId,
                ['status' => 'unpaid'],
                ['status' => 'paid', 'amount' => (int) $fine['amount']]
            );
        });
    }
}
