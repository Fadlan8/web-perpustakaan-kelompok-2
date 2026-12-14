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
use App\Services\Member\VerificationService;

final class MemberVerificationController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private VerificationService $verificationService
    ) {
        parent::__construct($view, $session);
    }

    public function approve(Request $request, int $id): Response
    {
        try {
            $this->verificationService->approve((int) $this->auth->id(), $id);
            return $this->redirect('/admin/members/' . $id, 'success', 'Akun anggota disetujui dan aktif.');
        } catch (DomainException $e) {
            return $this->redirect('/admin/members/' . $id, 'error', $e->getMessage());
        }
    }

    public function reject(Request $request, int $id): Response
    {
        try {
            $this->verificationService->reject(
                (int) $this->auth->id(),
                $id,
                $request->postString('rejection_reason')
            );
            return $this->redirect('/admin/members/' . $id, 'success', 'Pendaftaran anggota ditolak.');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/admin/members/' . $id, $e->errors());
        } catch (DomainException $e) {
            return $this->redirect('/admin/members/' . $id, 'error', $e->getMessage());
        }
    }

    public function status(Request $request, int $id): Response
    {
        try {
            $next = $this->verificationService->toggleStatus((int) $this->auth->id(), $id);
            $msg = $next === 'active' ? 'Anggota diaktifkan kembali.' : 'Anggota dinonaktifkan.';
            return $this->redirect('/admin/members/' . $id, 'success', $msg);
        } catch (DomainException $e) {
            return $this->redirect('/admin/members/' . $id, 'error', $e->getMessage());
        }
    }
}
