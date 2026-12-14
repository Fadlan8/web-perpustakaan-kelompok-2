<?php

declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Exceptions\DomainException;
use App\Exceptions\HttpException;
use App\Models\Member;
use App\Services\Loan\LoanCancellationService;
use App\Services\Loan\LoanRequestService;

final class LoanActionController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private Member $memberModel,
        private LoanRequestService $requestService,
        private LoanCancellationService $cancellationService
    ) {
        parent::__construct($view, $session);
    }

    public function request(Request $request): Response
    {
        $bookIdRaw = $request->postString('book_id');
        if (!ctype_digit($bookIdRaw) || (int) $bookIdRaw <= 0) {
            throw new HttpException(404, 'Buku tidak ditemukan.');
        }
        $bookId = (int) $bookIdRaw;
        try {
            $loanId = $this->requestService->submit((int) $this->auth->id(), $bookId);
            return $this->redirect(
                '/student/loans/' . $loanId,
                'success',
                'Pengajuan peminjaman berhasil dikirim dan menunggu persetujuan admin.'
            );
        } catch (DomainException $e) {
            return $this->redirect('/student/catalog/' . $bookId, 'error', $e->getMessage());
        }
    }

    public function cancel(Request $request, int $id): Response
    {
        $member = $this->memberModel->findByUserId((int) $this->auth->id());
        if ($member === null) {
            throw new HttpException(403, 'Profil anggota tidak ditemukan.');
        }
        try {
            $this->cancellationService->cancel((int) $this->auth->id(), 'student', (int) $member['id'], $id);
            return $this->redirect('/student/requests', 'success', 'Pengajuan berhasil dibatalkan.');
        } catch (DomainException $e) {
            return $this->redirect('/student/loans/' . $id, 'error', $e->getMessage());
        }
    }
}
