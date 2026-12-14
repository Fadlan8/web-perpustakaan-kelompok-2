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

final class LogoutController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function logout(Request $request): Response
    {
        $user = $this->auth->user();
        if ($user !== null) {
            $this->audit->recordSafe((int) $user['id'], 'auth.logout', 'user', (int) $user['id']);
        }
        $this->auth->logout();
        return $this->redirect('/login', 'success', 'Anda telah keluar dari sistem.');
    }
}
