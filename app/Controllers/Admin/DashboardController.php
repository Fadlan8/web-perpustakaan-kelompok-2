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
use App\Services\Audit\AuditPurgeService;
use App\Services\Audit\AuditService;
use App\Services\Loan\LoanExpiryService;
use App\Services\Notification\NotificationService;
use App\Services\Report\AdminDashboardService;

final class DashboardController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private AdminDashboardService $dashboardService,
        private LoanExpiryService $expiryService,
        private NotificationService $notificationService,
        private AuditPurgeService $purgeService,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $this->expiryService->expireBatch(15);
        $this->notificationService->generateDueReminders(20);
        $this->purgeService->purgeIfDue();
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.dashboard');
        return $this->render('admin/dashboard', [
            'pageTitle' => 'Dashboard — RUANGMP',
            'activeNav' => 'dashboard',
            'summary' => $this->dashboardService->summary(),
            'recentLoans' => $this->dashboardService->recentLoans(6),
            'chart' => $this->dashboardService->sevenDayPickups(),
            'nowUtc' => DateTimeHelper::nowUtc(),
        ], 'layouts/admin');
    }
}
