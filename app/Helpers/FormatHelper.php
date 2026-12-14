<?php

declare(strict_types=1);

namespace App\Helpers;

final class FormatHelper
{
    private const STATUS_LABELS = [
        'pending' => 'Menunggu',
        'active' => 'Aktif',
        'rejected' => 'Ditolak',
        'inactive' => 'Nonaktif',
        'approved' => 'Disetujui',
        'borrowed' => 'Dipinjam',
        'overdue' => 'Terlambat',
        'returned' => 'Dikembalikan',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
        'unpaid' => 'Belum Lunas',
        'paid' => 'Lunas',
        'good' => 'Baik',
        'damaged' => 'Rusak',
        'lost' => 'Hilang',
    ];

    public static function rupiah(int $amount): string
    {
        return 'Rp' . number_format($amount, 0, ',', '.');
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? ucfirst($status);
    }

    public static function statusBadgeClass(string $status): string
    {
        return match ($status) {
            'active', 'returned', 'paid', 'good' => 'badge-status-success',
            'approved', 'borrowed' => 'badge-status-info',
            'pending', 'damaged' => 'badge-status-warning',
            'rejected', 'overdue', 'unpaid', 'lost' => 'badge-status-danger',
            default => 'badge-status-muted',
        };
    }

    public static function csvCell(string $value): string
    {
        $trimmed = ltrim($value, " \t\r\n\0\x0B");
        $first = $trimmed !== '' ? $trimmed[0] : '';
        $rawFirst = $value !== '' ? $value[0] : '';
        $triggers = ['=', '+', '-', '@', "\t", "\r", "\n"];
        if (in_array($first, $triggers, true) || in_array($rawFirst, $triggers, true)) {
            return "'" . $value;
        }
        return $value;
    }
}
