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
use App\Exceptions\ValidationException;
use App\Models\LoanExtensionQuery;
use App\Services\Audit\AuditService;
use App\Services\Loan\LoanExtensionReviewService;

final class LoanExtensionController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private LoanExtensionQuery $extensionQuery,
        private LoanExtensionReviewService $reviewService,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $tab = $request->queryString('tab', 'pending') === 'reviewed' ? 'reviewed' : 'pending';
        $page = max(1, $request->queryInt('page', 1));
        $perPage = 15;
        $res = $this->extensionQuery->paginate($tab, $page, $perPage);
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.extensions', null, null, null, ['tab' => $tab]);
        return $this->render('admin/extensions/index', [
            'pageTitle' => 'Perpanjangan Peminjaman — RUANGMP',
            'activeNav' => 'extensions',
            'items' => $res['items'],
            'tab' => $tab,
            'page' => $page,
            'totalItems' => $res['total'],
            'totalPages' => max(1, (int) ceil($res['total'] / $perPage)),
        ], 'layouts/admin');
    }

    public function approve(Request $request, int $id): Response
    {
        try {
            $this->reviewService->approve((int) $this->auth->id(), $id);
            return $this->redirect('/admin/extensions', 'success', 'Permintaan perpanjangan disetujui.');
        } catch (DomainException $e) {
            return $this->redirect('/admin/extensions', 'error', $e->getMessage());
        }
    }

    public function reject(Request $request, int $id): Response
    {
        try {
            $this->reviewService->reject((int) $this->auth->id(), $id, $request->postString('rejection_reason'));
            return $this->redirect('/admin/extensions', 'success', 'Permintaan perpanjangan ditolak.');
        } catch (ValidationException | DomainException $e) {
            return $this->redirect('/admin/extensions', 'error', $e->getMessage());
        }
    }
}
