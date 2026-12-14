<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\Member\MemberPasswordService;

final class MemberPasswordController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private MemberPasswordService $passwordService
    ) {
        parent::__construct($view, $session);
    }

    public function reset(Request $request, int $id): Response
    {
        $tempPassword = $this->passwordService->resetTemporary((int) $this->auth->id(), $id);
        $this->session->set('_temp_password_' . $id, $tempPassword);
        return $this->redirect(
            '/admin/members/' . $id,
            'success',
            'Kata sandi sementara dibuat. Catat dan sampaikan secara privat (berlaku 24 jam).'
        );
    }
}
