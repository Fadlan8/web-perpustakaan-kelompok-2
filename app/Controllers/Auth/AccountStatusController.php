<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\Audit\AuditService;
use App\Services\Auth\LoginService;

final class AccountStatusController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private LoginService $loginService,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function show(Request $request): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return $this->redirect('/login');
        }
        if ((int) $user['must_change_password'] === 1) {
            return $this->redirect('/change-password');
        }
        if ((string) $user['status'] === 'active') {
            return $this->redirect($this->loginService->redirectTarget($user));
        }
        $this->audit->recordSafe((int) $user['id'], 'view.account_status', 'user', (int) $user['id']);
        return $this->render('auth/account-status', [
            'pageTitle' => 'Status Akun — RUANGMP',
            'user' => $user,
        ], 'layouts/auth');
    }
}
