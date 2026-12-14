<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\Audit\AuditService;
use App\Services\Report\StatisticService;
use DateTimeImmutable;
use DateTimeZone;

final class StatisticController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private StatisticService $statisticService,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $wib = new DateTimeZone('Asia/Jakarta');
        $today = (new DateTimeImmutable('today', $wib))->format('Y-m-d');
        $defaultStart = (new DateTimeImmutable('today', $wib))->modify('-29 days')->format('Y-m-d');
        $start = $this->validDate($request->queryString('start'), $defaultStart);
        $end = $this->validDate($request->queryString('end'), $today);
        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }
        $stats = $this->statisticService->collect($start, $end);
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.statistics', null, null, null, [
            'start' => $start, 'end' => $end,
        ]);
        return $this->render('admin/statistics/index', [
            'pageTitle' => 'Statistik — RUANGMP',
            'activeNav' => 'statistics',
            'start' => $start,
            'end' => $end,
            'stats' => $stats,
        ], 'layouts/admin');
    }

    private function validDate(string $raw, string $fallback): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) === 1 ? $raw : $fallback;
    }
}
