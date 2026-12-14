<?php

declare(strict_types=1);

namespace App\Services\Fine;

use App\Helpers\DateTimeHelper;

final class FineCalculator
{
    public function lateDays(string $dueAtUtc, string $refUtc): int
    {
        return DateTimeHelper::lateDaysFloor($dueAtUtc, $refUtc);
    }

    public function lateAmount(int $lateDays, int $dailyRate): int
    {
        return max(0, $lateDays) * max(0, $dailyRate);
    }

    public function estimateForLoan(array $loan, string $nowUtc): array
    {
        if ((string) $loan['status'] !== 'borrowed' || empty($loan['due_at'])) {
            return ['late_days' => 0, 'amount' => 0, 'is_overdue' => false];
        }
        $isOverdue = (string) $loan['due_at'] < $nowUtc;
        $days = $this->lateDays((string) $loan['due_at'], $nowUtc);
        $rate = (int) ($loan['daily_fine_rate'] ?? 0);
        return [
            'late_days' => $days,
            'amount' => $this->lateAmount($days, $rate),
            'is_overdue' => $isOverdue,
        ];
    }
}
