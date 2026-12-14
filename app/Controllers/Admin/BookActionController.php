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
use App\Services\Book\BookLifecycleService;
use App\Services\Book\BookService;

final class BookActionController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private BookService $bookService,
        private BookLifecycleService $lifecycle
    ) {
        parent::__construct($view, $session);
    }

    public function store(Request $request): Response
    {
        $input = $this->collectInput($request);
        try {
            $this->bookService->create((int) $this->auth->id(), $input, $request->file('cover'));
            return $this->redirect('/admin/books', 'success', 'Buku berhasil ditambahkan.');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/admin/books/create', $e->errors(), $input);
        }
    }

    public function update(Request $request, int $id): Response
    {
        $input = $this->collectInput($request);
        try {
            $this->bookService->update((int) $this->auth->id(), $id, $input, $request->file('cover'));
            return $this->redirect('/admin/books', 'success', 'Data buku berhasil diperbarui.');
        } catch (ValidationException | DomainException $e) {
            $errs = $e instanceof ValidationException ? $e->errors() : ['total_stock' => $e->getMessage()];
            return $this->redirectWithErrors('/admin/books/' . $id . '/edit', $errs, $input);
        }
    }

    public function status(Request $request, int $id): Response
    {
        $next = $this->lifecycle->toggleStatus((int) $this->auth->id(), $id);
        return $this->redirect('/admin/books', 'success', $next === 1 ? 'Buku diaktifkan.' : 'Buku dinonaktifkan.');
    }

    public function delete(Request $request, int $id): Response
    {
        try {
            $this->lifecycle->delete((int) $this->auth->id(), $id);
            return $this->redirect('/admin/books', 'success', 'Buku berhasil dihapus.');
        } catch (DomainException $e) {
            return $this->redirect('/admin/books', 'error', $e->getMessage());
        }
    }

    private function collectInput(Request $request): array
    {
        return [
            'category_id' => $request->postString('category_id'),
            'title' => $request->postString('title'),
            'author' => $request->postString('author'),
            'publisher' => $request->postString('publisher'),
            'isbn' => $request->postString('isbn'),
            'publication_year' => $request->postString('publication_year'),
            'total_stock' => $request->postString('total_stock'),
            'description' => $request->postString('description'),
        ];
    }
}
