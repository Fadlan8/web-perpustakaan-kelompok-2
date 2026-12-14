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
use App\Services\Loan\LoanPickupService;

final class LoanPickupController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private LoanPickupService $pickupService
    ) {
        parent::__construct($view, $session);
    }

    public function confirm(Request $request, int $id): Response
    {
        try {
            $this->pickupService->confirm((int) $this->auth->id(), $id);
            return $this->redirect('/admin/loans/' . $id, 'success', 'Pengambilan buku berhasil dikonfirmasi.');
        } catch (DomainException $e) {
            return $this->redirect('/admin/loans/' . $id, 'error', $e->getMessage());
        }
    }
}
