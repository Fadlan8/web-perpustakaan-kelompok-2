<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Exceptions\DomainException;
use App\Exceptions\HttpException;
use App\Exceptions\ValidationException;
use App\Helpers\DateTimeHelper;
use App\Models\Loan;
use App\Models\LoanQuery;
use App\Services\Audit\AuditService;
use App\Services\Fine\FineCalculator;
use App\Services\Loan\BookReturnService;

final class BookReturnController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private Loan $loanModel,
        private LoanQuery $loanQuery,
        private FineCalculator $calculator,
        private BookReturnService $returnService,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $page = max(1, $request->queryInt('page', 1));
        $perPage = 15;
        $q = $request->queryString('q');
        $now = DateTimeHelper::nowUtc();
        $res = $this->loanQuery->paginate(['status' => 'borrowed', 'q' => $q], $page, $perPage, $now);
        foreach ($res['items'] as &$item) {
            $item['estimate'] = $this->calculator->estimateForLoan($item, $now);
        }
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.returns', null, null, null, ['q' => $q]);
        return $this->render('admin/returns/index', [
            'pageTitle' => 'Pengembalian Buku — RUANGMP',
            'activeNav' => 'returns',
            'items' => $res['items'],
            'q' => $q,
            'nowUtc' => $now,
            'page' => $page,
            'totalItems' => $res['total'],
            'totalPages' => max(1, (int) ceil($res['total'] / $perPage)),
        ], 'layouts/admin');
    }

    public function show(Request $request, int $id): Response
    {
        $loan = $this->loanModel->findById($id);
        if ($loan === null) {
            throw new HttpException(404, 'Data pinjaman tidak ditemukan.');
        }
        if ((string) $loan['status'] !== 'borrowed') {
            return $this->redirect('/admin/loans/' . $id);
        }
        $now = DateTimeHelper::nowUtc();
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.return_form', 'loan', $id);
        return $this->render('admin/returns/show', [
            'pageTitle' => 'Proses Pengembalian — RUANGMP',
            'activeNav' => 'returns',
            'loan' => $loan,
            'estimate' => $this->calculator->estimateForLoan($loan, $now),
        ], 'layouts/admin');
    }

    public function confirm(Request $request, int $id): Response
    {
        $input = [
            'book_condition' => $request->postString('book_condition'),
            'is_circulatable' => $request->postString('is_circulatable'),
            'replacement_amount' => $request->postString('replacement_amount'),
            'condition_notes' => $request->postString('condition_notes'),
        ];
        try {
            $this->returnService->confirm((int) $this->auth->id(), $id, $input);
            return $this->redirect('/admin/loans/' . $id, 'success', 'Pengembalian berhasil dikonfirmasi.');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/admin/returns/' . $id, $e->errors(), $input);
        } catch (DomainException $e) {
            return $this->redirect('/admin/returns/' . $id, 'error', $e->getMessage());
        }
    }
}
