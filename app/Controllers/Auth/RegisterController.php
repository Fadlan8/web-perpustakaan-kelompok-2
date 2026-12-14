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
use App\Models\StudyProgram;
use App\Services\Auth\LoginService;
use App\Services\Auth\RegisterService;

final class RegisterController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private LoginService $loginService,
        private RegisterService $registerService,
        private StudyProgram $programModel
    ) {
        parent::__construct($view, $session);
    }

    public function show(Request $request): Response
    {
        $user = $this->auth->user();
        if ($user !== null) {
            return $this->redirect($this->loginService->redirectTarget($user));
        }
        return $this->render('auth/register', [
            'pageTitle' => 'Daftar Akun Mahasiswa — RUANGMP',
            'programs' => $this->programModel->listActive(),
        ], 'layouts/auth');
    }

    public function register(Request $request): Response
    {
        $input = [
            'nim' => $request->postString('nim'),
            'full_name' => $request->postString('full_name'),
            'study_program_id' => $request->postString('study_program_id'),
            'address' => $request->postString('address'),
            'phone' => $request->postString('phone'),
            'username' => $request->postString('username'),
            'password' => $request->postString('password', false),
            'password_confirmation' => $request->postString('password_confirmation', false),
        ];
        try {
            $this->registerService->register($input);
            return $this->redirect(
                '/login',
                'success',
                'Pendaftaran berhasil dikirim. Akun Anda menunggu verifikasi admin.'
            );
        } catch (ValidationException $e) {
            unset($input['password'], $input['password_confirmation']);
            return $this->redirectWithErrors('/register', $e->errors(), $input);
        }
    }
}
