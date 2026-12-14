<?php

declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\NotificationQuery;
use App\Services\Audit\AuditService;
use App\Services\Notification\NotificationService;

final class NotificationController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private NotificationQuery $query,
        private NotificationService $service,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $this->service->generateDueReminders(20);
        $page = max(1, $request->queryInt('page', 1));
        $res = $this->query->paginateForUser((int) $this->auth->id(), $page, 15);
        $this->audit->recordSafe((int) $this->auth->id(), 'view.student.notifications');
        return $this->render('shared/notifications', [
            'pageTitle' => 'Notifikasi — RUANGMP',
            'activeNav' => '',
            'readPostUrl' => '/student/notifications/read',
            'baseUrl' => '/student/notifications',
            'items' => $res['items'],
            'page' => $page,
            'totalItems' => $res['total'],
            'totalPages' => max(1, (int) ceil($res['total'] / 15)),
        ], 'layouts/student');
    }

    public function read(Request $request): Response
    {
        $all = $request->postString('all') === '1';
        $idRaw = $request->postString('id');
        $id = ctype_digit($idRaw) ? (int) $idRaw : null;
        $this->service->markRead((int) $this->auth->id(), $id, $all);
        return $this->redirect('/student/notifications', 'success', 'Status notifikasi diperbarui.');
    }
}
