<?php

declare(strict_types=1);

final class DemoTransactionSeeder
{
    public function seed(PDO $pdo, int $adminId, array $memberIds, array $bookIds): void
    {
        $now = time();
        $utc = static fn (int $offset): string => gmdate('Y-m-d H:i:s', $now + $offset);
        $specs = [
            ['DEMO-001', 0, 0, 'pending', -3600, null, null, null, null, null],
            ['DEMO-002', 1, 1, 'pending', -7200, null, null, null, null, null],
            ['DEMO-003', 2, 2, 'pending', -10800, null, null, null, null, null],
            ['DEMO-004', 3, 3, 'pending', -14400, null, null, null, null, null],
            ['DEMO-005', 4, 4, 'pending', -18000, null, null, null, null, null],
            ['DEMO-006', 0, 5, 'approved', -43200, -40000, 46400, null, null, null],
            ['DEMO-007', 1, 25, 'approved', -36000, -30000, 56400, null, null, null],
            ['DEMO-008', 2, 7, 'approved', -28800, -20000, 66400, null, null, null],
            ['DEMO-009', 3, 8, 'approved', -20000, -10000, 76400, null, null, null],
            ['DEMO-010', 4, 9, 'borrowed', -172800, -170000, -83600, -160000, 99200, null],
            ['DEMO-011', 5, 10, 'borrowed', -150000, -145000, -58600, -140000, 119200, null],
            ['DEMO-012', 6, 11, 'borrowed', -120000, -115000, -28600, -110000, 149200, null],
            ['DEMO-013', 7, 12, 'borrowed', -90000, -85000, 1400, -80000, 179200, null],
            ['DEMO-014', 8, 13, 'borrowed', -70000, -65000, 21400, -60000, 199200, null],
            ['DEMO-015', 9, 14, 'borrowed', -400000, -395000, -308600, -352800, -93600, null],
            ['DEMO-016', 10, 15, 'borrowed', -480000, -475000, -388600, -439200, -180000, null],
            ['DEMO-017', 11, 16, 'borrowed', -560000, -555000, -468600, -525600, -266400, null],
            ['DEMO-018', 5, 17, 'returned', -800000, -795000, -708600, -790000, -530800, -600000],
            ['DEMO-019', 6, 18, 'returned', -900000, -895000, -808600, -890000, -630800, -700000],
            ['DEMO-020', 7, 19, 'returned', -750000, -745000, -658600, -740000, -480800, -390000],
            ['DEMO-021', 12, 20, 'returned', -600000, -595000, -508600, -590000, -330800, -350000],
            ['DEMO-022', 8, 21, 'returned', -700000, -695000, -608600, -690000, -430800, -450000],
            ['DEMO-023', 9, 22, 'rejected', -200000, -190000, null, null, null, -190000],
            ['DEMO-024', 10, 23, 'cancelled', -250000, null, null, null, null, -240000],
            ['DEMO-025', 11, 24, 'expired', -300000, -295000, -208600, null, null, -208600],
        ];
        $loanIds = [];
        $sql = 'INSERT IGNORE INTO loans (loan_code, member_id, book_id, status, requested_at, approved_by, '
            . 'approved_at, pickup_deadline, borrowed_at, due_at, closed_at, daily_fine_rate, loan_duration_days, '
            . 'rejection_reason, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
        $stmt = $pdo->prepare($sql);
        foreach ($specs as $idx => $s) {
            $isAppr = $s[5] !== null;
            $stmt->execute([
                $s[0], $memberIds[$s[1]], $bookIds[$s[2]], $s[3], $utc($s[4]),
                $isAppr ? $adminId : null, $isAppr ? $utc($s[5]) : null,
                $s[6] !== null ? $utc($s[6]) : null, $s[7] !== null ? $utc($s[7]) : null,
                $s[8] !== null ? $utc($s[8]) : null, $s[9] !== null ? $utc($s[9]) : null,
                $isAppr ? 2000 : null, $isAppr ? 3 : null,
                $s[3] === 'rejected' ? 'Stok fisik sedang diperiksa.' : null, $utc($s[4]),
            ]);
            $loanIds[$idx] = (int) $pdo->lastInsertId();
        }
        $this->seedRelated($pdo, $adminId, $loanIds, $bookIds, $utc);
    }

    private function seedRelated(PDO $pdo, int $adminId, array $loanIds, array $bookIds, callable $utc): void
    {
        if (empty($loanIds[17])) {
            return;
        }
        $retSql = 'INSERT IGNORE INTO book_returns (loan_id, received_by, book_condition, is_circulatable, '
            . 'late_days, condition_notes, returned_at) VALUES (?,?,?,?,?,?,?)';
        $ret = $pdo->prepare($retSql);
        $ret->execute([$loanIds[17], $adminId, 'good', 1, 0, null, $utc(-600000)]);
        $ret->execute([$loanIds[18], $adminId, 'good', 1, 0, null, $utc(-700000)]);
        $ret->execute([$loanIds[19], $adminId, 'good', 1, 1, 'Terlambat 1 hari penuh.', $utc(-390000)]);
        $ret->execute([$loanIds[20], $adminId, 'damaged', 0, 0, 'Jilid lepas tidak layak edar.', $utc(-350000)]);
        $ret->execute([$loanIds[21], $adminId, 'lost', 0, 0, 'Buku hilang saat praktikum.', $utc(-450000)]);
        $dec = $pdo->prepare('UPDATE books SET total_stock = total_stock - 1 WHERE id = ? AND total_stock > 0');
        $dec->execute([$bookIds[20]]);
        $dec->execute([$bookIds[21]]);

        $fineSql = 'INSERT IGNORE INTO fines (loan_id, type, amount, status, notes, paid_at, received_by, created_at) '
            . 'VALUES (?,?,?,?,?,?,?,?)';
        $fine = $pdo->prepare($fineSql);
        $fine->execute([$loanIds[19], 'late', 2000, 'paid', 'Terlambat 1 hari.', $utc(-389000), $adminId, $utc(-390000)]);
        $fine->execute([$loanIds[20], 'damage', 35000, 'unpaid', 'Kerusakan berat.', null, null, $utc(-350000)]);
        $fine->execute([$loanIds[21], 'loss', 65000, 'paid', 'Penggantian buku hilang.', $utc(-449000), $adminId, $utc(-450000)]);

        $extSql = 'INSERT IGNORE INTO loan_extensions (loan_id, previous_due_at, new_due_at, reason, status, '
            . 'reviewed_by, reviewed_at, created_at) VALUES (?,?,?,?,?,?,?,?)';
        $ext = $pdo->prepare($extSql);
        $ext->execute([$loanIds[10], $utc(-140000 + 259200), $utc(119200), 'Masih menyusun laporan.', 'approved', $adminId, $utc(-100000), $utc(-110000)]);
        $ext->execute([$loanIds[11], $utc(149200), null, 'Referensi tambahan ujian.', 'pending', null, null, $utc(-30000)]);
    }
}
