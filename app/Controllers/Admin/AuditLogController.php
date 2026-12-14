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
use App\Models\AuditQuery;
use App\Services\Audit\AuditPurgeService;
use App\Services\Audit\AuditService;

final class AuditLogController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private AuditQuery $auditQuery,
        private AuditPurgeService $purgeService,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $this->purgeService->purgeIfDue();
        $page = max(1, $request->queryInt('page', 1));
        $start = $request->queryString('start');
        $end = $request->queryString('end');
        $filters = [
            'actor' => $request->queryString('actor'),
            'action' => $request->queryString('action'),
            'start' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) === 1 ? $start : '',
            'end' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) === 1 ? $end : '',
        ];
        $res = $this->auditQuery->paginate($filters, $page, 20);
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.audit_logs', null, null, null, $filters);
        return $this->render('admin/audit-logs/index', [
            'pageTitle' => 'Audit Log — RUANGMP',
            'activeNav' => 'audit-logs',
            'items' => $res['items'],
            'filters' => $filters,
            'purgeBlocker' => $this->purgeService->blockerMessage(),
            'page' => $page,
            'totalItems' => $res['total'],
            'totalPages' => max(1, (int) ceil($res['total'] / 20)),
        ], 'layouts/admin');
    }

    public function show(Request $request, int $id): Response
    {
        $entry = $this->auditQuery->findById($id);
        if ($entry === null) {
            throw new HttpException(404, 'Entri audit log tidak ditemukan.');
        }
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.audit_log_detail', 'audit_log', $id);
        return $this->render('admin/audit-logs/show', [
            'pageTitle' => 'Detail Audit Log #' . $id . ' — RUANGMP',
            'activeNav' => 'audit-logs',
            'entry' => $entry,
        ], 'layouts/admin');
    }
}
