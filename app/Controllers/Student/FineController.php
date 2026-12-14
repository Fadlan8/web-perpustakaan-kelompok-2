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
use App\Models\Fine;
use App\Models\FineQuery;
use App\Models\Member;
use App\Services\Audit\AuditService;
use App\Services\Fine\FineCalculator;

final class FineController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private Member $memberModel,
        private Fine $fineModel,
        private FineQuery $fineQuery,
        private FineCalculator $calculator,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $member = $this->requireMember();
        $page = max(1, $request->queryInt('page', 1));
        $perPage = 15;
        $now = DateTimeHelper::nowUtc();
        $res = $this->fineQuery->paginate(['member_id' => $member['id']], $page, $perPage);
        $overdueLoans = $this->fineQuery->listActiveOverdueForMember((int) $member['id'], $now);
        foreach ($overdueLoans as &$ol) {
            $ol['estimate'] = $this->calculator->estimateForLoan($ol, $now);
        }
        $this->audit->recordSafe((int) $this->auth->id(), 'view.student.fines');
        return $this->render('student/fines', [
            'pageTitle' => 'Denda Saya — RUANGMP',
            'activeNav' => 'fines',
            'items' => $res['items'],
            'overdueLoans' => $overdueLoans,
            'unpaidTotal' => $this->fineModel->sumUnpaidForMember((int) $member['id']),
            'page' => $page,
            'totalItems' => $res['total'],
            'totalPages' => max(1, (int) ceil($res['total'] / $perPage)),
        ], 'layouts/student');
    }

    public function show(Request $request, int $id): Response
    {
        $member = $this->requireMember();
        $fine = $this->fineModel->findById($id, (int) $member['id']);
        if ($fine === null) {
            throw new HttpException(404, 'Tagihan denda tidak ditemukan.');
        }
        $this->audit->recordSafe((int) $this->auth->id(), 'view.student.fine_detail', 'fine', $id);
        return $this->render('student/fine-detail', [
            'pageTitle' => 'Detail Tagihan Denda — RUANGMP',
            'activeNav' => 'fines',
            'fine' => $fine,
        ], 'layouts/student');
    }

    private function requireMember(): array
    {
        $member = $this->memberModel->findByUserId((int) $this->auth->id());
        if ($member === null) {
            throw new HttpException(403, 'Profil anggota tidak ditemukan.');
        }
        return $member;
    }
}
