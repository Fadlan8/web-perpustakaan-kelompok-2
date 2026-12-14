<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\DateTimeHelper;
use App\Models\Category;
use App\Services\Audit\AuditService;
use App\Services\Report\CsvExportService;
use App\Services\Report\ReportService;
use DateTimeImmutable;
use DateTimeZone;

final class ReportController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private ReportService $reportService,
        private CsvExportService $csvService,
        private Category $categoryModel,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);
        $page = max(1, $request->queryInt('page', 1));
        $res = $this->reportService->query($filters, $page, 15);
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.reports', null, null, null, $filters);
        return $this->render('admin/reports/index', [
            'pageTitle' => 'Laporan Peminjaman — RUANGMP',
            'activeNav' => 'reports',
            'items' => $res['items'],
            'categories' => $this->categoryModel->listAll(),
            'filters' => $filters,
            'nowUtc' => DateTimeHelper::nowUtc(),
            'page' => $page,
            'totalItems' => $res['total'],
            'totalPages' => max(1, (int) ceil($res['total'] / 15)),
        ], 'layouts/admin');
    }

    public function print(Request $request): Response
    {
        $filters = $this->filters($request);
        $res = $this->reportService->query($filters, null);
        $this->audit->recordSafe((int) $this->auth->id(), 'report.printed', null, null, null, $filters);
        return $this->render('admin/reports/print', [
            'pageTitle' => 'Cetak Laporan — RUANGMP',
            'activeNav' => 'reports',
            'items' => $res['items'],
            'filters' => $filters,
            'generatedAt' => DateTimeHelper::toWib(DateTimeHelper::nowUtc()),
            'nowUtc' => DateTimeHelper::nowUtc(),
        ], 'layouts/admin');
    }

    public function csv(Request $request): Response
    {
        $filters = $this->filters($request);
        $res = $this->reportService->query($filters, null);
        $csv = $this->csvService->buildLoansCsv($res['items']);
        $this->audit->recordSafe((int) $this->auth->id(), 'report.exported_csv', null, null, null, $filters);
        return (new Response())->csv('laporan-ruangmp-' . date('Ymd-His') . '.csv', $csv);
    }

    private function filters(Request $request): array
    {
        $wib = new DateTimeZone('Asia/Jakarta');
        $today = (new DateTimeImmutable('today', $wib))->format('Y-m-d');
        $startDef = (new DateTimeImmutable('today', $wib))->modify('-29 days')->format('Y-m-d');
        $start = $request->queryString('start');
        $end = $request->queryString('end');
        $start = preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) === 1 ? $start : $startDef;
        $end = preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) === 1 ? $end : $today;
        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }
        return [
            'start' => $start,
            'end' => $end,
            'status' => $request->queryString('status'),
            'category_id' => $request->queryInt('category_id', 0),
        ];
    }
}
