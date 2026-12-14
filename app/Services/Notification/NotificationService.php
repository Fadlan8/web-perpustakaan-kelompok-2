<?php

declare(strict_types=1);

namespace App\Services\Notification;

use App\Helpers\DateTimeHelper;
use App\Models\Notification;
use App\Models\NotificationQuery;
use App\Services\Audit\AuditService;

final class NotificationService
{
    public function __construct(
        private Notification $notificationModel,
        private NotificationQuery $query,
        private AuditService $audit
    ) {
    }

    public function generateDueReminders(int $limit = 30): void
    {
        $now = DateTimeHelper::nowUtc();
        $soon = DateTimeHelper::addSecondsUtc($now, 86400);
        $loans = $this->query->listLoansNeedingDueAlerts($now, $soon, $limit);
        foreach ($loans as $loan) {
            $id = (int) $loan['id'];
            $uid = (int) $loan['user_id'];
            $due = (string) $loan['due_at'];
            if ($due < $now) {
                $this->notificationModel->insertIgnore(
                    $uid,
                    'loan:' . $id . ':overdue:' . $due,
                    'loan_overdue',
                    'Pinjaman Terlambat',
                    'Buku "' . $loan['book_title'] . '" (' . $loan['loan_code'] . ') telah melewati jatuh tempo.',
                    '/student/loans/' . $id,
                    $now
                );
            } else {
                $this->notificationModel->insertIgnore(
                    $uid,
                    'loan:' . $id . ':due:' . $due,
                    'loan_due_soon',
                    'Pengingat Jatuh Tempo',
                    'Buku "' . $loan['book_title'] . '" jatuh tempo pada ' . DateTimeHelper::toWib($due) . '.',
                    '/student/loans/' . $id,
                    $now
                );
            }
        }
    }

    public function markRead(int $userId, ?int $id, bool $all): void
    {
        $now = DateTimeHelper::nowUtc();
        if ($all) {
            $count = $this->query->markAllRead($userId, $now);
            $this->audit->recordSafe($userId, 'notification.read_all', 'notification', null, null, ['count' => $count]);
            return;
        }
        if ($id !== null && $id > 0) {
            $this->query->markOneRead($userId, $id, $now);
            $this->audit->recordSafe($userId, 'notification.read', 'notification', $id);
        }
    }
}
