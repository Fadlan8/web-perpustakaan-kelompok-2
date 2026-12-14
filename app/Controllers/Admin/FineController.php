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
use App\Models\Fine;
use App\Models\FineQuery;
use App\Models\LibrarySetting;
use App\Services\Audit\AuditService;

final class FineController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private Fine $fineModel,
        private FineQuery $fineQuery,
        private LibrarySetting $settingModel,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $status = $request->queryString('status', 'unpaid');
        if (!in_array($status, ['unpaid', 'paid', 'all'], true)) {
            $status = 'unpaid';
        }
        $q = $request->queryString('q');
        $page = max(1, $request->queryInt('page', 1));
        $perPage = 15;
        $res = $this->fineQuery->paginate(['status' => $status, 'q' => $q], $page, $perPage);
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.fines', null, null, null, ['status' => $status, 'q' => $q]);
        return $this->render('admin/fines/index', [
            'pageTitle' => 'Denda — RUANGMP',
            'activeNav' => 'fines',
            'items' => $res['items'],
            'metrics' => $this->fineQuery->summaryMetrics(),
            'policy' => $this->settingModel->getPolicy(),
            'status' => $status,
            'q' => $q,
            'page' => $page,
            'totalItems' => $res['total'],
            'totalPages' => max(1, (int) ceil($res['total'] / $perPage)),
        ], 'layouts/admin');
    }

    public function show(Request $request, int $id): Response
    {
        $fine = $this->fineModel->findById($id);
        if ($fine === null) {
            throw new HttpException(404, 'Tagihan denda tidak ditemukan.');
        }
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.fine_detail', 'fine', $id);
        return $this->render('admin/fines/show', [
            'pageTitle' => 'Detail Tagihan Denda — RUANGMP',
            'activeNav' => 'fines',
            'fine' => $fine,
        ], 'layouts/admin');
    }
}
