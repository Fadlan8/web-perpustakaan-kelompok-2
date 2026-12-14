<?php

declare(strict_types=1);

final class GrantGenerator
{
    private const READ_INSERT_ONLY = ['book_returns', 'audit_logs'];
    private const NO_DELETE = ['loans', 'loan_extensions', 'fines', 'notifications', 'library_settings'];
    private const CRUD_TABLES = ['users', 'members', 'study_programs', 'categories', 'books'];

    public function statements(string $dbName, string $appUser, string $host = '127.0.0.1'): array
    {
        $safeDb = $this->validateDb($dbName);
        $user = $this->validateUser($appUser);
        $safeHost = $host === 'localhost' ? 'localhost' : '127.0.0.1';
        $target = sprintf("'%s'@'%s'", $user, $safeHost);
        $list = [];
        foreach (self::CRUD_TABLES as $table) {
            $list[] = sprintf('GRANT SELECT, INSERT, UPDATE, DELETE ON `%s`.`%s` TO %s', $safeDb, $table, $target);
        }
        foreach (self::NO_DELETE as $table) {
            $list[] = sprintf('GRANT SELECT, INSERT, UPDATE ON `%s`.`%s` TO %s', $safeDb, $table, $target);
        }
        foreach (self::READ_INSERT_ONLY as $table) {
            $list[] = sprintf('GRANT SELECT, INSERT ON `%s`.`%s` TO %s', $safeDb, $table, $target);
        }
        $list[] = sprintf('GRANT EXECUTE ON PROCEDURE `%s`.purge_old_audit_logs TO %s', $safeDb, $target);
        $list[] = 'FLUSH PRIVILEGES';
        return $list;
    }

    private function validateDb(string $dbName): string
    {
        if (!in_array($dbName, ['ruangmp', 'ruangmp_test'], true)) {
            throw new InvalidArgumentException('Allowed DB names: ruangmp, ruangmp_test');
        }
        return $dbName;
    }

    private function validateUser(string $user): string
    {
        if (preg_match('/^[a-z0-9_]{3,32}$/', $user) !== 1) {
            throw new InvalidArgumentException('App DB username must match [a-z0-9_]{3,32}');
        }
        return $user;
    }
}
