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
use App\Services\Loan\LoanApprovalService;

final class LoanApprovalController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private LoanApprovalService $approvalService
    ) {
        parent::__construct($view, $session);
    }

    public function approve(Request $request, int $id): Response
    {
        try {
            $this->approvalService->approve((int) $this->auth->id(), $id);
            return $this->redirect('/admin/loans/' . $id, 'success', 'Peminjaman disetujui dan stok direservasi.');
        } catch (DomainException $e) {
            return $this->redirect('/admin/loans/' . $id, 'error', $e->getMessage());
        }
    }

    public function reject(Request $request, int $id): Response
    {
        try {
            $this->approvalService->reject((int) $this->auth->id(), $id, $request->postString('rejection_reason'));
            return $this->redirect('/admin/loans/' . $id, 'success', 'Pengajuan peminjaman ditolak.');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/admin/loans/' . $id, $e->errors());
        } catch (DomainException $e) {
            return $this->redirect('/admin/loans/' . $id, 'error', $e->getMessage());
        }
    }
}
