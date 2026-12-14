<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Exceptions\DomainException;

final class LibrarySetting
{
    private const DEFAULTS = [
        'max_active_loans' => '3',
        'loan_duration_days' => '3',
        'pickup_deadline_hours' => '24',
        'daily_fine_amount' => '2000',
        'max_loan_extensions' => '1',
        'extension_duration_days' => '3',
        'block_unpaid_fines' => '1',
    ];

    public function __construct(private Database $db)
    {
    }

    public function getAll(): array
    {
        $stmt = $this->db->connection()->prepare(
            'SELECT setting_key, setting_value, updated_at FROM library_settings ORDER BY id ASC'
        );
        $stmt->execute();
        $map = self::DEFAULTS;
        foreach ($stmt->fetchAll() as $row) {
            $map[(string) $row['setting_key']] = (string) $row['setting_value'];
        }
        return $map;
    }

    public function getPolicy(): array
    {
        $raw = $this->getAll();
        $policy = [
            'max_active_loans' => (int) ($raw['max_active_loans'] ?? 3),
            'loan_duration_days' => (int) ($raw['loan_duration_days'] ?? 3),
            'pickup_deadline_hours' => (int) ($raw['pickup_deadline_hours'] ?? 24),
            'daily_fine_amount' => (int) ($raw['daily_fine_amount'] ?? 2000),
            'max_loan_extensions' => (int) ($raw['max_loan_extensions'] ?? 1),
            'extension_duration_days' => (int) ($raw['extension_duration_days'] ?? 3),
            'block_unpaid_fines' => ($raw['block_unpaid_fines'] ?? '1') === '1',
        ];
        if ($policy['max_active_loans'] < 1 || $policy['loan_duration_days'] < 1 || $policy['pickup_deadline_hours'] < 1) {
            throw new DomainException('Konfigurasi kebijakan perpustakaan tidak valid.', 500);
        }
        return $policy;
    }

    public function upsertMany(array $values, int $adminId, string $nowUtc): void
    {
        $sql = 'INSERT INTO library_settings (setting_key, setting_value, updated_by, updated_at) '
            . 'VALUES (:k, :v, :ub, :ua) ON DUPLICATE KEY UPDATE '
            . 'setting_value = VALUES(setting_value), updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)';
        $stmt = $this->db->connection()->prepare($sql);
        foreach ($values as $key => $val) {
            $stmt->execute(['k' => $key, 'v' => (string) $val, 'ub' => $adminId, 'ua' => $nowUtc]);
        }
    }
}
