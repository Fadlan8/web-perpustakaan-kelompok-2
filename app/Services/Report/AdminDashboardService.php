<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Core\Database;
use DateTimeImmutable;
use DateTimeZone;

final class AdminDashboardService
{
    private const DAY_NAMES = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    public function __construct(private Database $db)
    {
    }

    public function summary(): array
    {
        $pdo = $this->db->connection();
        $titles = (int) $pdo->query('SELECT COUNT(*) FROM books WHERE is_active = 1')->fetchColumn();
        $members = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active'")->fetchColumn();
        $borrowed = (int) $pdo->query("SELECT COUNT(*) FROM loans WHERE status = 'borrowed'")->fetchColumn();
        $pendingLoans = (int) $pdo->query("SELECT COUNT(*) FROM loans WHERE status = 'pending'")->fetchColumn();
        $pendingMembers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'pending'")->fetchColumn();
        $pendingExt = (int) $pdo->query("SELECT COUNT(*) FROM loan_extensions WHERE status = 'pending'")->fetchColumn();
        $unpaid = (int) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'unpaid'")->fetchColumn();
        return [
            'total_titles' => $titles,
            'active_members' => $members,
            'borrowed_count' => $borrowed,
            'pending_loans' => $pendingLoans,
            'pending_members' => $pendingMembers,
            'pending_extensions' => $pendingExt,
            'unpaid_fines' => $unpaid,
        ];
    }

    public function recentLoans(int $limit = 6): array
    {
        $stmt = $this->db->connection()->prepare(
            'SELECT l.id, l.loan_code, l.status, l.pickup_deadline, l.borrowed_at, l.due_at, '
            . 'b.title AS book_title, m.full_name AS member_name, m.nim '
            . 'FROM loans l INNER JOIN books b ON b.id = l.book_id '
            . 'INNER JOIN members m ON m.id = l.member_id ORDER BY l.id DESC LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function sevenDayPickups(): array
    {
        $wib = new DateTimeZone('Asia/Jakarta');
        $utc = new DateTimeZone('UTC');
        $todayWib = new DateTimeImmutable('today', $wib);
        $startWib = $todayWib->modify('-6 days');
        $endWib = $todayWib->modify('+1 day');
        $stmt = $this->db->connection()->prepare(
            'SELECT borrowed_at FROM loans WHERE borrowed_at >= :s AND borrowed_at < :e'
        );
        $stmt->execute([
            's' => $startWib->setTimezone($utc)->format('Y-m-d H:i:s'),
            'e' => $endWib->setTimezone($utc)->format('Y-m-d H:i:s'),
        ]);
        $counts = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $startWib->modify('+' . $i . ' days');
            $counts[$d->format('Y-m-d')] = 0;
        }
        foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $ts) {
            $key = (new DateTimeImmutable((string) $ts, $utc))->setTimezone($wib)->format('Y-m-d');
            if (isset($counts[$key])) {
                $counts[$key]++;
            }
        }
        $labels = [];
        foreach (array_keys($counts) as $ymd) {
            $d = new DateTimeImmutable($ymd, $wib);
            $labels[] = self::DAY_NAMES[(int) $d->format('w')] . ' ' . $d->format('d/m');
        }
        return ['labels' => $labels, 'values' => array_values($counts)];
    }
}
