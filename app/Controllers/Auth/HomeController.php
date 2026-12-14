<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\Auth\LoginService;

final class HomeController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private LoginService $loginService
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return $this->redirect('/login');
        }
        return $this->redirect($this->loginService->redirectTarget($user));
    }
}
