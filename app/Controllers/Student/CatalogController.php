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
use App\Models\Book;
use App\Models\BookQuery;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Member;
use App\Services\Audit\AuditService;
use App\Services\Book\BookStockService;
use App\Services\Loan\LoanExpiryService;
use App\Services\Member\MemberEligibilityService;

final class CatalogController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private Book $bookModel,
        private BookQuery $bookQuery,
        private Category $categoryModel,
        private Member $memberModel,
        private Loan $loanModel,
        private BookStockService $stockService,
        private MemberEligibilityService $eligibility,
        private LoanExpiryService $expiryService,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $this->expiryService->expireBatch(10);
        $page = max(1, $request->queryInt('page', 1));
        $perPage = 12;
        $filters = [
            'only_active' => true,
            'q' => $request->queryString('q'),
            'category_id' => $request->queryInt('category_id', 0),
        ];
        $res = $this->bookQuery->paginate($filters, $page, $perPage);
        $items = $this->stockService->attachAvailability($res['items'], DateTimeHelper::nowUtc());
        $this->audit->recordSafe((int) $this->auth->id(), 'view.student.catalog', null, null, null, [
            'q' => $filters['q'], 'category_id' => $filters['category_id'],
        ]);
        return $this->render('student/catalog', [
            'pageTitle' => 'Katalog Buku — RUANGMP',
            'activeNav' => 'catalog',
            'items' => $items,
            'categories' => $this->categoryModel->listActive(),
            'filters' => $filters,
            'page' => $page,
            'totalItems' => $res['total'],
            'totalPages' => max(1, (int) ceil($res['total'] / $perPage)),
        ], 'layouts/student');
    }

    public function show(Request $request, int $id): Response
    {
        $this->expiryService->expireBatch(10);
        $book = $this->bookModel->findById($id);
        if ($book === null || (int) $book['is_active'] !== 1 || (int) $book['category_active'] !== 1) {
            throw new HttpException(404, 'Buku tidak ditemukan.');
        }
        $user = $this->auth->user();
        $member = $this->memberModel->findByUserId((int) $user['id']);
        if ($member === null) {
            throw new HttpException(403, 'Profil anggota tidak ditemukan.');
        }
        $member['user_status'] = $user['status'];
        $now = DateTimeHelper::nowUtc();
        $available = $this->stockService->availableForBook($book, $now);
        $elig = $this->eligibility->summary($member, $now);
        $hasOpen = $this->loanModel->hasOpenTitleForMember((int) $member['id'], $id, $now);
        $this->audit->recordSafe((int) $user['id'], 'view.student.book_detail', 'book', $id);
        return $this->render('student/book-detail', [
            'pageTitle' => $book['title'] . ' — RUANGMP',
            'activeNav' => 'catalog',
            'book' => $book,
            'available' => $available,
            'elig' => $elig,
            'hasOpen' => $hasOpen,
        ], 'layouts/student');
    }
}
