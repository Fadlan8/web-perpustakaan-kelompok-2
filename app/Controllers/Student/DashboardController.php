<?php

declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Exceptions\HttpException;
use App\Helpers\DateTimeHelper;
use App\Models\BookQuery;
use App\Models\Fine;
use App\Models\LoanQuery;
use App\Models\Member;
use App\Services\Audit\AuditService;
use App\Services\Book\BookStockService;
use App\Services\Member\MemberEligibilityService;

final class DashboardController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private Member $memberModel,
        private LoanQuery $loanQuery,
        private Fine $fineModel,
        private BookQuery $bookQuery,
        private BookStockService $stockService,
        private MemberEligibilityService $eligibility,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $user = $this->auth->user();
        $member = $this->memberModel->findByUserId((int) $user['id']);
        if ($member === null) {
            throw new HttpException(403, 'Profil anggota tidak ditemukan.');
        }
        $member['user_status'] = $user['status'];
        $now = DateTimeHelper::nowUtc();
        $elig = $this->eligibility->summary($member, $now);
        $pending = $this->loanQuery->countPendingForMember((int) $member['id']);
        $unpaidTotal = $this->fineModel->sumUnpaidForMember((int) $member['id']);
        $soonest = $this->loanQuery->findSoonestDueForMember((int) $member['id']);
        $latestBooks = $this->stockService->attachAvailability($this->bookQuery->listLatestActive(4), $now);
        $this->audit->recordSafe((int) $user['id'], 'view.student.dashboard');
        return $this->render('student/dashboard', [
            'pageTitle' => 'Beranda Mahasiswa — RUANGMP',
            'activeNav' => 'dashboard',
            'member' => $member,
            'elig' => $elig,
            'pendingCount' => $pending,
            'unpaidTotal' => $unpaidTotal,
            'soonest' => $soonest,
            'latestBooks' => $latestBooks,
        ], 'layouts/student');
    }
}
