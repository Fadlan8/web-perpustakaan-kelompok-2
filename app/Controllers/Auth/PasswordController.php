<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Exceptions\ValidationException;
use App\Services\Audit\AuditService;
use App\Services\Auth\LoginService;
use App\Services\Auth\PasswordService;

final class PasswordController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private PasswordService $passwordService,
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
        $this->audit->recordSafe((int) $user['id'], 'view.change_password', 'user', (int) $user['id']);
        return $this->render('auth/change-password', [
            'pageTitle' => 'Ubah Kata Sandi — RUANGMP',
            'forced' => (int) $user['must_change_password'] === 1,
        ], 'layouts/auth');
    }

    public function change(Request $request): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return $this->redirect('/login');
        }
        $forced = (int) $user['must_change_password'] === 1;
        try {
            $this->passwordService->changePassword(
                $user,
                $request->postString('current_password', false),
                $request->postString('new_password', false),
                $request->postString('password_confirmation', false),
                $forced
            );
            $updated = $this->auth->user() ?? $user;
            $updated['must_change_password'] = 0;
            return $this->redirect(
                $this->loginService->redirectTarget($updated),
                'success',
                'Kata sandi berhasil diperbarui.'
            );
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/change-password', $e->errors());
        }
    }
}
