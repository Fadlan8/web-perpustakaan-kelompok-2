<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Core\Database;
use App\Helpers\DateTimeHelper;
use DateTimeImmutable;
use DateTimeZone;

final class StatisticService
{
    public function __construct(private Database $db)
    {
    }

    public function collect(string $startYmd, string $endYmd): array
    {
        [$startUtc, $endUtc] = DateTimeHelper::wibRangeToUtc($startYmd, $endYmd);
        $pdo = $this->db->connection();
        $stmtTx = $pdo->prepare('SELECT COUNT(*) FROM loans WHERE requested_at >= :s AND requested_at < :e');
        $stmtTx->execute(['s' => $startUtc, 'e' => $endUtc]);

        $stmtRet = $pdo->prepare(
            "SELECT COUNT(*) AS denom, COALESCE(SUM(CASE WHEN br.returned_at <= l.due_at THEN 1 ELSE 0 END), 0) AS num "
            . "FROM book_returns br INNER JOIN loans l ON l.id = br.loan_id "
            . "WHERE br.returned_at >= :s AND br.returned_at < :e AND br.book_condition != 'lost'"
        );
        $stmtRet->execute(['s' => $startUtc, 'e' => $endUtc]);
        $ret = $stmtRet->fetch();
        $denom = (int) ($ret['denom'] ?? 0);

        $stmtPaid = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'paid' AND paid_at >= :s AND paid_at < :e");
        $stmtPaid->execute(['s' => $startUtc, 'e' => $endUtc]);

        return [
            'total_transactions' => (int) $stmtTx->fetchColumn(),
            'on_time_ratio' => $denom > 0 ? round(((int) $ret['num'] / $denom) * 100, 1) : null,
            'paid_fines' => (int) $stmtPaid->fetchColumn(),
            'unpaid_fines' => (int) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'unpaid'")->fetchColumn(),
            'trend' => $this->pickupTrend($startYmd, $endYmd, $startUtc, $endUtc),
            'by_category' => $this->fetchRows(
                'SELECT c.name, COUNT(l.id) AS total FROM loans l INNER JOIN books b ON b.id = l.book_id '
                . 'INNER JOIN categories c ON c.id = b.category_id '
                . 'WHERE l.borrowed_at >= :s AND l.borrowed_at < :e GROUP BY c.id, c.name ORDER BY total DESC',
                $startUtc, $endUtc
            ),
            'popular_books' => $this->fetchRows(
                'SELECT b.title, b.author, COUNT(l.id) AS pickups FROM loans l INNER JOIN books b ON b.id = l.book_id '
                . 'WHERE l.borrowed_at >= :s AND l.borrowed_at < :e GROUP BY b.id, b.title, b.author ORDER BY pickups DESC, b.id ASC LIMIT 5',
                $startUtc, $endUtc
            ),
            'active_members' => $this->fetchRows(
                'SELECT m.nim, m.full_name, COUNT(l.id) AS pickups FROM loans l INNER JOIN members m ON m.id = l.member_id '
                . 'WHERE l.borrowed_at >= :s AND l.borrowed_at < :e GROUP BY m.id, m.nim, m.full_name ORDER BY pickups DESC, m.id ASC LIMIT 5',
                $startUtc, $endUtc
            ),
        ];
    }

    private function pickupTrend(string $startYmd, string $endYmd, string $sUtc, string $eUtc): array
    {
        $wib = new DateTimeZone('Asia/Jakarta');
        $utc = new DateTimeZone('UTC');
        $stmt = $this->db->connection()->prepare('SELECT borrowed_at FROM loans WHERE borrowed_at >= :s AND borrowed_at < :e');
        $stmt->execute(['s' => $sUtc, 'e' => $eUtc]);
        $bins = [];
        $cur = new DateTimeImmutable($startYmd, $wib);
        $end = new DateTimeImmutable($endYmd, $wib);
        while ($cur <= $end && count($bins) < 90) {
            $bins[$cur->format('Y-m-d')] = 0;
            $cur = $cur->modify('+1 day');
        }
        foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $ts) {
            $k = (new DateTimeImmutable((string) $ts, $utc))->setTimezone($wib)->format('Y-m-d');
            if (isset($bins[$k])) {
                $bins[$k]++;
            }
        }
        return ['labels' => array_keys($bins), 'values' => array_values($bins)];
    }

    private function fetchRows(string $sql, string $sUtc, string $eUtc): array
    {
        $stmt = $this->db->connection()->prepare($sql);
        $stmt->execute(['s' => $sUtc, 'e' => $eUtc]);
        return $stmt->fetchAll();
    }
}
