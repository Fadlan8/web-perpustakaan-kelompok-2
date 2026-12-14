<?php

declare(strict_types=1);

namespace App\Helpers;

use DateTimeImmutable;
use DateTimeZone;

final class DateTimeHelper
{
    public static function nowUtc(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    }

    public static function addSecondsUtc(string $utcDatetime, int $seconds): string
    {
        $dt = new DateTimeImmutable($utcDatetime, new DateTimeZone('UTC'));
        $ts = $dt->getTimestamp() + $seconds;
        return (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    public static function toWib(?string $utcDatetime, string $format = 'd M Y H:i'): string
    {
        if ($utcDatetime === null || $utcDatetime === '') {
            return '-';
        }
        $dt = new DateTimeImmutable($utcDatetime, new DateTimeZone('UTC'));
        return $dt->setTimezone(new DateTimeZone('Asia/Jakarta'))->format($format) . ' WIB';
    }

    public static function toWibDate(?string $utcDatetime): string
    {
        if ($utcDatetime === null || $utcDatetime === '') {
            return '-';
        }
        $dt = new DateTimeImmutable($utcDatetime, new DateTimeZone('UTC'));
        return $dt->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d M Y');
    }

    public static function wibRangeToUtc(string $startYmd, string $endYmd): array
    {
        $wib = new DateTimeZone('Asia/Jakarta');
        $utc = new DateTimeZone('UTC');
        $start = (new DateTimeImmutable($startYmd . ' 00:00:00', $wib))->setTimezone($utc);
        $end = (new DateTimeImmutable($endYmd . ' 00:00:00', $wib))->modify('+1 day')->setTimezone($utc);
        return [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')];
    }

    public static function lateDaysFloor(string $dueUtc, string $refUtc): int
    {
        $due = (new DateTimeImmutable($dueUtc, new DateTimeZone('UTC')))->getTimestamp();
        $ref = (new DateTimeImmutable($refUtc, new DateTimeZone('UTC')))->getTimestamp();
        $diff = max(0, $ref - $due);
        return intdiv($diff, 86400);
    }
}
