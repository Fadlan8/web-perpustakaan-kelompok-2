<?php

declare(strict_types=1);

namespace App\Services\Loan;

use App\Core\Database;
use App\Exceptions\DomainException;
use App\Exceptions\HttpException;
use App\Helpers\DateTimeHelper;
use App\Models\Book;
use App\Models\BookReturn;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanExtension;
use App\Models\Member;
use App\Models\Notification;
use App\Services\Audit\AuditService;
use App\Services\Fine\FineCalculator;
use App\Validators\ReturnValidator;

final class BookReturnService
{
    public function __construct(
        private Database $db,
        private Member $memberModel,
        private Book $bookModel,
        private Loan $loanModel,
        private LoanExtension $extensionModel,
        private BookReturn $returnModel,
        private Fine $fineModel,
        private FineCalculator $calculator,
        private ReturnValidator $validator,
        private Notification $notificationModel,
        private AuditService $audit
    ) {
    }

    public function confirm(int $adminId, int $loanId, array $input): array
    {
        $data = $this->validator->validate($input);
        $ref = $this->loanModel->findById($loanId);
        if ($ref === null) {
            throw new HttpException(404, 'Data peminjaman tidak ditemukan.');
        }
        $now = DateTimeHelper::nowUtc();
        return (array) $this->db->transaction(function () use ($adminId, $loanId, $ref, $data, $now): array {
            $this->memberModel->findForUpdate((int) $ref['member_id']);
            $book = $this->bookModel->findForUpdate((int) $ref['book_id']);
            $loan = $this->loanModel->findForUpdate($loanId);
            if ($book === null || $loan === null || (string) $loan['status'] !== 'borrowed') {
                throw new DomainException('Hanya pinjaman berstatus dipinjam yang dapat dikembalikan.', 409);
            }
            if ($this->returnModel->findByLoanId($loanId) !== null) {
                throw new DomainException('Pengembalian untuk pinjaman ini sudah tercatat.', 409);
            }
            $lateDays = $this->calculator->lateDays((string) $loan['due_at'], $now);
            $lateAmount = $this->calculator->lateAmount($lateDays, (int) ($loan['daily_fine_rate'] ?? 0));
            $this->extensionModel->rejectPendingForLoan($loanId, 'Pinjaman ditutup melalui pengembalian.', $now);
            $this->returnModel->create([
                'loan_id' => $loanId, 'received_by' => $adminId, 'book_condition' => $data['book_condition'],
                'is_circulatable' => $data['is_circulatable'], 'late_days' => $lateDays,
                'condition_notes' => $data['condition_notes'], 'returned_at' => $now,
            ]);
            $this->loanModel->updateState($loanId, ['status' => 'returned', 'closed_at' => $now, 'updated_at' => $now]);
            if ($data['is_circulatable'] === 0 && (int) $book['total_stock'] > 0) {
                $this->bookModel->adjustStock((int) $book['id'], -1, $now);
            }
            $fines = $this->createFines($loanId, $lateDays, $lateAmount, $data, $now);
            $this->notificationModel->insertIgnore(
                (int) $ref['member_user_id'], 'loan:' . $loanId . ':returned', 'loan_returned',
                'Pengembalian Tercatat', 'Pengembalian "' . $ref['book_title'] . '" tercatat.', '/student/loans/' . $loanId, $now
            );
            $this->audit->record($adminId, 'loan.returned', 'loan', $loanId, ['status' => 'borrowed'], [
                'condition' => $data['book_condition'], 'late_days' => $lateDays, 'fines' => count($fines),
            ]);
            return ['late_days' => $lateDays, 'late_amount' => $lateAmount, 'fines' => $fines];
        });
    }

    private function createFines(int $loanId, int $lateDays, int $lateAmount, array $data, string $now): array
    {
        $created = [];
        if ($lateAmount > 0) {
            $created[] = $this->fineModel->create([
                'loan_id' => $loanId, 'type' => 'late', 'amount' => $lateAmount,
                'notes' => 'Keterlambatan ' . $lateDays . ' hari.', 'created_at' => $now,
            ]);
        }
        if ($data['replacement_amount'] > 0 && in_array($data['book_condition'], ['damaged', 'lost'], true)) {
            $type = $data['book_condition'] === 'lost' ? 'loss' : 'damage';
            $created[] = $this->fineModel->create([
                'loan_id' => $loanId, 'type' => $type, 'amount' => $data['replacement_amount'],
                'notes' => $data['condition_notes'], 'created_at' => $now,
            ]);
        }
        return $created;
    }
}
