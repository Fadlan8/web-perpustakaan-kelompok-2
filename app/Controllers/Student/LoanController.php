<?php

declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Exceptions\HttpException;
use App\Helpers\DateTimeHelper;
use App\Models\BookReturn;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanExtension;
use App\Models\LoanQuery;
use App\Models\Member;
use App\Services\Audit\AuditService;
use App\Services\Fine\FineCalculator;
use App\Services\Loan\LoanExpiryService;

final class LoanController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private Member $memberModel,
        private Loan $loanModel,
        private LoanQuery $loanQuery,
        private LoanExtension $extensionModel,
        private BookReturn $returnModel,
        private Fine $fineModel,
        private FineCalculator $calculator,
        private LoanExpiryService $expiryService,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function requests(Request $request): Response
    {
        return $this->renderList($request, 'requests', ['pending', 'approved', 'rejected', 'cancelled', 'expired'], 'Pengajuan');
    }

    public function index(Request $request): Response
    {
        return $this->renderList($request, 'loans', ['approved', 'borrowed'], 'Pinjaman Aktif');
    }

    public function history(Request $request): Response
    {
        return $this->renderList($request, 'history', ['returned', 'rejected', 'cancelled', 'expired'], 'Riwayat');
    }

    public function show(Request $request, int $id): Response
    {
        $this->expiryService->expireBatch(10);
        $member = $this->memberModel->findByUserId((int) $this->auth->id());
        $loan = $member !== null ? $this->loanModel->findById($id, (int) $member['id']) : null;
        if ($loan === null) {
            throw new HttpException(404, 'Data peminjaman tidak ditemukan.');
        }
        $now = DateTimeHelper::nowUtc();
        $this->audit->recordSafe((int) $this->auth->id(), 'view.student.loan_detail', 'loan', $id);
        return $this->render('student/loan-detail', [
            'pageTitle' => 'Detail Pinjaman ' . $loan['loan_code'] . ' — RUANGMP',
            'activeNav' => 'loans',
            'loan' => $loan,
            'effectiveStatus' => LoanQuery::effectiveStatus($loan, $now),
            'estimate' => $this->calculator->estimateForLoan($loan, $now),
            'extensions' => $this->extensionModel->listByLoan($id),
            'returnRecord' => $this->returnModel->findByLoanId($id),
            'fines' => $this->fineModel->listByLoan($id),
            'nowUtc' => $now,
        ], 'layouts/student');
    }

    private function renderList(Request $request, string $nav, array $statuses, string $title): Response
    {
        $this->expiryService->expireBatch(10);
        $member = $this->memberModel->findByUserId((int) $this->auth->id());
        if ($member === null) {
            throw new HttpException(403, 'Profil anggota tidak ditemukan.');
        }
        $page = max(1, $request->queryInt('page', 1));
        $now = DateTimeHelper::nowUtc();
        $res = $this->loanQuery->paginate(['member_id' => $member['id'], 'statuses' => $statuses], $page, 15, $now);
        $this->audit->recordSafe((int) $this->auth->id(), 'view.student.' . $nav);
        return $this->render('student/' . $nav, [
            'pageTitle' => $title . ' — RUANGMP', 'activeNav' => $nav, 'items' => $res['items'],
            'nowUtc' => $now, 'page' => $page, 'totalItems' => $res['total'],
            'totalPages' => max(1, (int) ceil($res['total'] / 15)),
        ], 'layouts/student');
    }
}
