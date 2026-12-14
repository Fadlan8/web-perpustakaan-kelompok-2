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
use App\Models\Book;
use App\Models\BookQuery;
use App\Models\Category;
use App\Services\Audit\AuditService;
use App\Services\Book\BookStockService;

final class BookController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private Book $bookModel,
        private BookQuery $bookQuery,
        private Category $categoryModel,
        private BookStockService $stockService,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $page = max(1, $request->queryInt('page', 1));
        $perReq = $request->queryInt('per_page', 15);
        $perPage = in_array($perReq, [10, 15, 25, 50], true) ? $perReq : 15;
        $filters = [
            'q' => $request->queryString('q'),
            'category_id' => $request->queryInt('category_id', 0),
            'status' => $request->queryString('status'),
        ];
        $res = $this->bookQuery->paginate($filters, $page, $perPage);
        $items = $this->stockService->attachAvailability($res['items'], DateTimeHelper::nowUtc());
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.books', null, null, null, $filters);
        return $this->render('admin/books/index', [
            'pageTitle' => 'Data Buku — RUANGMP',
            'activeNav' => 'books',
            'items' => $items,
            'categories' => $this->categoryModel->listAll(),
            'filters' => $filters,
            'page' => $page,
            'perPage' => $perPage,
            'totalItems' => $res['total'],
            'totalPages' => max(1, (int) ceil($res['total'] / $perPage)),
        ], 'layouts/admin');
    }

    public function createForm(Request $request): Response
    {
        return $this->render('admin/books/form', [
            'pageTitle' => 'Tambah Buku — RUANGMP',
            'activeNav' => 'books',
            'book' => null,
            'categories' => $this->categoryModel->listActive(),
            'actionUrl' => '/admin/books/create',
        ], 'layouts/admin');
    }

    public function edit(Request $request, int $id): Response
    {
        $book = $this->bookModel->findById($id);
        if ($book === null) {
            throw new HttpException(404, 'Buku tidak ditemukan.');
        }
        return $this->render('admin/books/form', [
            'pageTitle' => 'Ubah Buku — RUANGMP',
            'activeNav' => 'books',
            'book' => $book,
            'categories' => $this->categoryModel->listAll(),
            'actionUrl' => '/admin/books/' . $id . '/update',
        ], 'layouts/admin');
    }
}
