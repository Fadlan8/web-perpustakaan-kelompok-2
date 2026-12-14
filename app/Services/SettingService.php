<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Validator;
use App\Exceptions\ValidationException;
use App\Helpers\DateTimeHelper;
use App\Models\LibrarySetting;
use App\Services\Audit\AuditService;

final class SettingService
{
    private const BOUNDS = [
        'max_active_loans' => [1, 20, 'Maksimal pinjaman aktif'],
        'loan_duration_days' => [1, 365, 'Lama pinjam default (hari)'],
        'pickup_deadline_hours' => [1, 168, 'Batas pengambilan (jam)'],
        'daily_fine_amount' => [0, 1000000, 'Denda per hari (Rp)'],
        'max_loan_extensions' => [0, 10, 'Maksimal perpanjangan'],
        'extension_duration_days' => [1, 365, 'Durasi perpanjangan (hari)'],
    ];

    public function __construct(
        private Database $db,
        private LibrarySetting $settingModel,
        private AuditService $audit
    ) {
    }

    public function update(int $adminId, array $input): void
    {
        $v = new Validator();
        $clean = [];
        foreach (self::BOUNDS as $key => [$min, $max, $label]) {
            $raw = trim((string) ($input[$key] ?? ''));
            if ($raw === '' || !ctype_digit($raw)) {
                $v->addError($key, $label . ' harus berupa bilangan bulat.');
                continue;
            }
            $val = (int) $raw;
            $v->intRange($key, $val, $min, $max, $label);
            $clean[$key] = (string) $val;
        }
        $block = trim((string) ($input['block_unpaid_fines'] ?? '0'));
        $v->inList('block_unpaid_fines', $block, ['0', '1'], 'Blokir denda belum lunas');
        $clean['block_unpaid_fines'] = $block;
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        $old = $this->settingModel->getAll();
        $this->db->transaction(function () use ($adminId, $old, $clean): void {
            $this->settingModel->upsertMany($clean, $adminId, DateTimeHelper::nowUtc());
            $this->audit->record($adminId, 'settings.updated', 'library_settings', null, $old, $clean);
        });
    }
}
