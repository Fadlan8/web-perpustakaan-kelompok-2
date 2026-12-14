<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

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
use App\Services\Audit\AuditService;
use App\Services\Fine\FineCalculator;
use App\Services\Loan\LoanExpiryService;

final class LoanController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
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

    public function index(Request $request): Response
    {
        $this->expiryService->expireBatch(15);
        $page = max(1, $request->queryInt('page', 1));
        $perPage = 15;
        $filters = ['status' => $request->queryString('status'), 'q' => $request->queryString('q')];
        $now = DateTimeHelper::nowUtc();
        $res = $this->loanQuery->paginate($filters, $page, $perPage, $now);
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.loans', null, null, null, $filters);
        return $this->render('admin/loans/index', [
            'pageTitle' => 'Peminjaman — RUANGMP',
            'activeNav' => 'loans',
            'items' => $res['items'],
            'filters' => $filters,
            'nowUtc' => $now,
            'page' => $page,
            'totalItems' => $res['total'],
            'totalPages' => max(1, (int) ceil($res['total'] / $perPage)),
        ], 'layouts/admin');
    }

    public function show(Request $request, int $id): Response
    {
        $this->expiryService->expireBatch(10);
        $loan = $this->loanModel->findById($id);
        if ($loan === null) {
            throw new HttpException(404, 'Data peminjaman tidak ditemukan.');
        }
        $now = DateTimeHelper::nowUtc();
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.loan_detail', 'loan', $id);
        return $this->render('admin/loans/show', [
            'pageTitle' => 'Detail Peminjaman ' . $loan['loan_code'] . ' — RUANGMP',
            'activeNav' => 'loans',
            'loan' => $loan,
            'effectiveStatus' => LoanQuery::effectiveStatus($loan, $now),
            'estimate' => $this->calculator->estimateForLoan($loan, $now),
            'extensions' => $this->extensionModel->listByLoan($id),
            'returnRecord' => $this->returnModel->findByLoanId($id),
            'fines' => $this->fineModel->listByLoan($id),
        ], 'layouts/admin');
    }
}
