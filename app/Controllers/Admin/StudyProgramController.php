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
use App\Models\StudyProgram;
use App\Services\Audit\AuditService;
use App\Services\Member\StudyProgramService;

final class StudyProgramController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private StudyProgram $programModel,
        private StudyProgramService $service,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $q = $request->queryString('q');
        $items = $this->programModel->listAll($q);
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.study_programs', null, null, null, [
            'q' => $q,
        ]);
        return $this->render('admin/study-programs/index', [
            'pageTitle' => 'Program Studi — RUANGMP',
            'activeNav' => 'study-programs',
            'items' => $items,
            'q' => $q,
        ], 'layouts/admin');
    }

    public function store(Request $request): Response
    {
        $code = $request->postString('code');
        $name = $request->postString('name');
        try {
            $this->service->create((int) $this->auth->id(), $code, $name);
            return $this->redirect('/admin/study-programs', 'success', 'Program studi berhasil ditambahkan.');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/admin/study-programs', $e->errors(), ['code' => $code, 'name' => $name]);
        }
    }

    public function update(Request $request, int $id): Response
    {
        try {
            $this->service->update((int) $this->auth->id(), $id, $request->postString('code'), $request->postString('name'));
            return $this->redirect('/admin/study-programs', 'success', 'Program studi berhasil diperbarui.');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/admin/study-programs', $e->errors());
        }
    }

    public function status(Request $request, int $id): Response
    {
        $next = $this->service->toggleStatus((int) $this->auth->id(), $id);
        $msg = $next === 1 ? 'Program studi diaktifkan.' : 'Program studi dinonaktifkan.';
        return $this->redirect('/admin/study-programs', 'success', $msg);
    }

    public function delete(Request $request, int $id): Response
    {
        try {
            $this->service->delete((int) $this->auth->id(), $id);
            return $this->redirect('/admin/study-programs', 'success', 'Program studi berhasil dihapus.');
        } catch (DomainException $e) {
            return $this->redirect('/admin/study-programs', 'error', $e->getMessage());
        }
    }
}
