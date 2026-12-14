<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Exceptions\HttpException;
use App\Helpers\DateTimeHelper;
use App\Models\Member;
use App\Models\MemberQuery;
use App\Models\StudyProgram;
use App\Services\Audit\AuditService;

final class MemberController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private Member $memberModel,
        private MemberQuery $memberQuery,
        private StudyProgram $programModel,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $q = $request->queryString('q');
        $status = $request->queryString('status');
        $page = max(1, $request->queryInt('page', 1));
        $perPage = 15;
        $res = $this->memberQuery->paginate($q, $status, $page, $perPage, DateTimeHelper::nowUtc());
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.members', null, null, null, [
            'q' => $q, 'status' => $status,
        ]);
        return $this->render('admin/members/index', [
            'pageTitle' => 'Anggota — RUANGMP',
            'activeNav' => 'members',
            'items' => $res['items'],
            'q' => $q,
            'status' => $status,
            'page' => $page,
            'totalItems' => $res['total'],
            'totalPages' => max(1, (int) ceil($res['total'] / $perPage)),
        ], 'layouts/admin');
    }

    public function createForm(Request $request): Response
    {
        return $this->render('admin/members/form', [
            'pageTitle' => 'Tambah Anggota — RUANGMP',
            'activeNav' => 'members',
            'member' => null,
            'programs' => $this->programModel->listActive(),
            'actionUrl' => '/admin/members/create',
        ], 'layouts/admin');
    }

    public function show(Request $request, int $id): Response
    {
        $member = $this->memberModel->findById($id);
        if ($member === null) {
            throw new HttpException(404, 'Anggota tidak ditemukan.');
        }
        $key = '_temp_password_' . $id;
        $tempPassword = $this->session->get($key);
        $this->session->remove($key);
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.member_detail', 'member', $id);
        return $this->render('admin/members/show', [
            'pageTitle' => 'Detail Anggota — RUANGMP',
            'activeNav' => 'members',
            'member' => $member,
            'tempPassword' => is_string($tempPassword) ? $tempPassword : null,
        ], 'layouts/admin');
    }

    public function edit(Request $request, int $id): Response
    {
        $member = $this->memberModel->findById($id);
        if ($member === null) {
            throw new HttpException(404, 'Anggota tidak ditemukan.');
        }
        return $this->render('admin/members/form', [
            'pageTitle' => 'Ubah Anggota — RUANGMP',
            'activeNav' => 'members',
            'member' => $member,
            'programs' => $this->programModel->listAll(),
            'actionUrl' => '/admin/members/' . $id . '/update',
        ], 'layouts/admin');
    }
}
