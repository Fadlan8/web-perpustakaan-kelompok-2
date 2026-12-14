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
use App\Services\Loan\LoanCancellationService;

final class LoanCancellationController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private LoanCancellationService $cancellationService
    ) {
        parent::__construct($view, $session);
    }

    public function cancel(Request $request, int $id): Response
    {
        try {
            $this->cancellationService->cancel((int) $this->auth->id(), 'admin', null, $id);
            return $this->redirect('/admin/loans/' . $id, 'success', 'Peminjaman berhasil dibatalkan.');
        } catch (DomainException $e) {
            return $this->redirect('/admin/loans/' . $id, 'error', $e->getMessage());
        }
    }
}
