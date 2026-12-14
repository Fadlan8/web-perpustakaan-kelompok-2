<?php

declare(strict_types=1);

final class DbInstaller
{
    private const ALLOWED_DBS = ['ruangmp', 'ruangmp_test'];

    private const SCHEMA_FILES = [
        'database/schema/01_users.sql',
        'database/schema/02_study_programs.sql',
        'database/schema/03_members.sql',
        'database/schema/04_categories.sql',
        'database/schema/05_books.sql',
        'database/schema/06_loans.sql',
        'database/schema/07_loan_extensions.sql',
        'database/schema/08_book_returns.sql',
        'database/schema/09_fines.sql',
        'database/schema/10_notifications.sql',
        'database/schema/11_library_settings.sql',
        'database/schema/12_audit_logs.sql',
        'database/migrations/001_audit_purge_procedure.sql',
        'database/seeds/01_library_settings.sql',
    ];

    private array $warnings = [];

    public function connectServer(string $host, int $port, string $user, string $password): PDO
    {
        $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port);
        return new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    public function install(PDO $pdo, string $rootDir, string $dbName, bool $withMasterSeed): int
    {
        if (!in_array($dbName, self::ALLOWED_DBS, true)) {
            throw new InvalidArgumentException('Database must be ruangmp or ruangmp_test');
        }
        $this->warnings = [];
        $pdo->exec(sprintf(
            'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
            $dbName
        ));
        $pdo->exec(sprintf('USE `%s`', $dbName));
        $pdo->exec("SET time_zone = '+00:00'");
        $files = self::SCHEMA_FILES;
        if ($withMasterSeed) {
            $files[] = 'database/seeds/02_default_master.sql';
        }
        foreach ($files as $rel) {
            $this->runStep($pdo, $rootDir, $rel);
        }
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = :db AND table_type = :type'
        );
        $stmt->execute(['db' => $dbName, 'type' => 'BASE TABLE']);
        return (int) $stmt->fetchColumn();
    }

    public function warnings(): array
    {
        return $this->warnings;
    }

    private function runStep(PDO $pdo, string $rootDir, string $rel): void
    {
        try {
            $this->executeSqlFile($pdo, $rootDir . '/' . $rel);
        } catch (PDOException $e) {
            if ($rel === 'database/migrations/001_audit_purge_procedure.sql' && str_contains($e->getMessage(), '1558')) {
                $this->warnings[] = 'Purge procedure skipped (MariaDB 1558 mysql.proc requires mysql_upgrade).';
                return;
            }
            throw $e;
        }
    }

    public function executeSqlFile(PDO $pdo, string $path): void
    {
        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new RuntimeException('Cannot read SQL file: ' . $path);
        }
        $parts = array_filter(array_map('trim', explode(';', $sql)), static fn (string $s): bool => $s !== '');
        foreach ($parts as $statement) {
            $pdo->exec($statement);
        }
    }
}
