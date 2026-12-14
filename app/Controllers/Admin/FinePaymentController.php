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
use App\Services\Fine\FinePaymentService;

final class FinePaymentController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private FinePaymentService $paymentService
    ) {
        parent::__construct($view, $session);
    }

    public function pay(Request $request, int $id): Response
    {
        try {
            $this->paymentService->pay((int) $this->auth->id(), $id);
            return $this->redirect('/admin/fines/' . $id, 'success', 'Pembayaran tunai berhasil dikonfirmasi.');
        } catch (DomainException $e) {
            return $this->redirect('/admin/fines/' . $id, 'error', $e->getMessage());
        }
    }
}
