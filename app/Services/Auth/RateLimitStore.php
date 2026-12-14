<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Exceptions\HttpException;

final class RateLimitStore
{
    public function __construct(private string $dir, private string $secret)
    {
    }

    public function ensureDir(): void
    {
        if (!is_dir($this->dir) || !is_writable($this->dir)) {
            throw new HttpException(503, 'Layanan pembatasan akses tidak tersedia.');
        }
    }

    public function pathFor(string $key): string
    {
        $hmac = hash_hmac('sha256', $key, $this->secret !== '' ? $this->secret : 'ruangmp-rate-key');
        return rtrim($this->dir, '/\\') . '/' . $hmac . '.json';
    }

    public function readRetryAfter(string $path, int $limit, int $windowSec, int $now): int
    {
        if (!is_file($path)) {
            return 0;
        }
        $fp = fopen($path, 'c+');
        if ($fp === false || !flock($fp, LOCK_SH)) {
            if (is_resource($fp)) {
                fclose($fp);
            }
            throw new HttpException(503, 'Layanan pembatasan akses gagal.');
        }
        $times = $this->readPruned($fp, $windowSec, $now);
        flock($fp, LOCK_UN);
        fclose($fp);
        if (count($times) < $limit) {
            return 0;
        }
        return max(1, ((int) min($times) + $windowSec) - $now);
    }

    public function appendTimestamp(string $path, int $windowSec, int $now): void
    {
        $fp = fopen($path, 'c+');
        if ($fp === false || !flock($fp, LOCK_EX)) {
            if (is_resource($fp)) {
                fclose($fp);
            }
            throw new HttpException(503, 'Layanan pembatasan akses gagal.');
        }
        $times = $this->readPruned($fp, $windowSec, $now);
        $times[] = $now;
        $times = array_slice($times, -50);
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($times) ?: '[]');
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
    }

    private function readPruned($fp, int $windowSec, int $now): array
    {
        rewind($fp);
        $raw = stream_get_contents($fp);
        $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
        if (!is_array($data)) {
            return [];
        }
        $cutoff = $now - $windowSec;
        return array_values(array_filter($data, static fn ($t): bool => is_int($t) && $t > $cutoff));
    }
}
