<?php

declare(strict_types=1);

final class DemoSeeder
{
    public function seed(PDO $pdo, int $adminId): string
    {
        $existingBooks = (int) $pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
        $existingLoans = (int) $pdo->query('SELECT COUNT(*) FROM loans')->fetchColumn();
        if ($existingBooks > 0 || $existingLoans > 0) {
            throw new RuntimeException('Database demo tidak kosong; seed dibatalkan agar data tidak tertimpa.');
        }
        $progIds = array_map('intval', $pdo->query('SELECT id FROM study_programs ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN));
        $catIds = array_map('intval', $pdo->query('SELECT id FROM categories ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN));
        if (count($progIds) < 5 || count($catIds) < 6) {
            throw new RuntimeException('Master prodi/kategori belum tersedia.');
        }
        $demoPassword = bin2hex(random_bytes(6));
        $hash = password_hash($demoPassword, PASSWORD_DEFAULT);
        $now = gmdate('Y-m-d H:i:s');
        $pdo->beginTransaction();
        try {
            $memberIds = $this->seedStudents($pdo, $adminId, $progIds, $hash, $now);
            $bookIds = $this->seedBooks($pdo, $catIds, $now);
            (new DemoTransactionSeeder())->seed($pdo, $adminId, $memberIds, $bookIds);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return $demoPassword;
    }

    private function seedStudents(PDO $pdo, int $adminId, array $progIds, string $hash, string $now): array
    {
        $uStmt = $pdo->prepare(
            'INSERT INTO users (username, display_name, password_hash, role, status, verified_by, verified_at, '
            . 'session_version, must_change_password, password_changed_at, created_at, updated_at) '
            . 'VALUES (?,?,?,?,?,?,?,1,0,?,?,?)'
        );
        $mStmt = $pdo->prepare(
            'INSERT INTO members (user_id, study_program_id, nim, full_name, address, phone, created_at, updated_at) '
            . 'VALUES (?,?,?,?,?,?,?,?)'
        );
        $memberIds = [];
        foreach (DemoCatalogData::studentNames() as $i => $name) {
            $num = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
            $status = $i === 13 ? 'pending' : ($i === 14 ? 'rejected' : 'active');
            $uStmt->execute([
                'mhs' . $num, $name, $hash, 'student', $status,
                $status === 'active' ? $adminId : null, $status === 'active' ? $now : null, $now, $now, $now,
            ]);
            $uid = (int) $pdo->lastInsertId();
            $mStmt->execute([
                $uid, $progIds[$i % count($progIds)], 'DEMO00' . $num, $name,
                'Jl. Kampus No. ' . ($i + 1) . ', Kota Pendidikan', '0812000000' . $num, $now, $now,
            ]);
            $memberIds[] = (int) $pdo->lastInsertId();
        }
        return $memberIds;
    }

    private function seedBooks(PDO $pdo, array $catIds, string $now): array
    {
        $stmt = $pdo->prepare(
            'INSERT INTO books (category_id, book_code, title, author, publisher, publication_year, '
            . 'total_stock, is_active, created_at, updated_at) VALUES (?,?,?,?,?,?,?,1,?,?)'
        );
        $bookIds = [];
        foreach (DemoCatalogData::books() as $i => $b) {
            $code = 'BK-' . str_pad((string) ($i + 101), 4, '0', STR_PAD_LEFT);
            $stmt->execute([$catIds[$b[4]], $code, $b[0], $b[1], $b[2], (int) $b[3], (int) $b[5], $now, $now]);
            $bookIds[] = (int) $pdo->lastInsertId();
        }
        return $bookIds;
    }
}
