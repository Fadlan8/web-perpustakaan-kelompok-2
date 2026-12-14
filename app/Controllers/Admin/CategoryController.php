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
use App\Models\Category;
use App\Services\Audit\AuditService;
use App\Services\Book\CategoryService;

final class CategoryController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private Category $categoryModel,
        private CategoryService $service,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $q = $request->queryString('q');
        $items = $this->categoryModel->listAll($q);
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.categories', null, null, null, [
            'q' => $q,
        ]);
        return $this->render('admin/categories/index', [
            'pageTitle' => 'Kategori Buku — RUANGMP',
            'activeNav' => 'categories',
            'items' => $items,
            'q' => $q,
        ], 'layouts/admin');
    }

    public function store(Request $request): Response
    {
        $name = $request->postString('name');
        $desc = $request->postString('description');
        try {
            $this->service->create((int) $this->auth->id(), $name, $desc);
            return $this->redirect('/admin/categories', 'success', 'Kategori berhasil ditambahkan.');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/admin/categories', $e->errors(), ['name' => $name, 'description' => $desc]);
        }
    }

    public function update(Request $request, int $id): Response
    {
        $name = $request->postString('name');
        $desc = $request->postString('description');
        try {
            $this->service->update((int) $this->auth->id(), $id, $name, $desc);
            return $this->redirect('/admin/categories', 'success', 'Kategori berhasil diperbarui.');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/admin/categories', $e->errors());
        }
    }

    public function status(Request $request, int $id): Response
    {
        try {
            $next = $this->service->toggleStatus((int) $this->auth->id(), $id);
            $msg = $next === 1 ? 'Kategori diaktifkan.' : 'Kategori dinonaktifkan.';
            return $this->redirect('/admin/categories', 'success', $msg);
        } catch (DomainException $e) {
            return $this->redirect('/admin/categories', 'error', $e->getMessage());
        }
    }

    public function delete(Request $request, int $id): Response
    {
        try {
            $this->service->delete((int) $this->auth->id(), $id);
            return $this->redirect('/admin/categories', 'success', 'Kategori berhasil dihapus.');
        } catch (DomainException $e) {
            return $this->redirect('/admin/categories', 'error', $e->getMessage());
        }
    }
}
