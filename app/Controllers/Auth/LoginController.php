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
use App\Services\Auth\LoginService;

final class LoginController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private LoginService $loginService
    ) {
        parent::__construct($view, $session);
    }

    public function show(Request $request): Response
    {
        $user = $this->auth->user();
        if ($user !== null) {
            return $this->redirect($this->loginService->redirectTarget($user));
        }
        return $this->render('auth/login', ['pageTitle' => 'Masuk — RUANGMP'], 'layouts/auth');
    }

    public function login(Request $request): Response
    {
        $username = $request->postString('username');
        $password = $request->postString('password', false);
        try {
            $target = $this->loginService->attempt($username, $password, $request->remoteAddr());
            return $this->redirect($target, 'success', 'Berhasil masuk. Selamat datang');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/login', $e->errors(), ['username' => $username]);
        }
    }
}
