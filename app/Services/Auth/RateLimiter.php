<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Exceptions\HttpException;

final class RateLimiter
{
    private const MAX_ACCOUNT = 5;
    private const MAX_IP = 25;
    private const WINDOW_SEC = 900;

    public function __construct(private RateLimitStore $store)
    {
    }

    public function check(string $username, string $ip): void
    {
        $this->store->ensureDir();
        $now = time();
        $retryAcct = $this->store->readRetryAfter(
            $this->store->pathFor('acct:' . $username),
            self::MAX_ACCOUNT,
            self::WINDOW_SEC,
            $now
        );
        $retryIp = $this->store->readRetryAfter(
            $this->store->pathFor('ip:' . $ip),
            self::MAX_IP,
            self::WINDOW_SEC,
            $now
        );
        $retry = max($retryAcct, $retryIp);
        if ($retry > 0) {
            throw new HttpException(
                429,
                'Terlalu banyak percobaan masuk. Coba lagi nanti.',
                ['Retry-After' => (string) $retry]
            );
        }
    }

    public function recordFailure(string $username, string $ip): void
    {
        $this->store->ensureDir();
        $now = time();
        $paths = [$this->store->pathFor('acct:' . $username), $this->store->pathFor('ip:' . $ip)];
        sort($paths);
        foreach ($paths as $path) {
            $this->store->appendTimestamp($path, self::WINDOW_SEC, $now);
        }
    }

    public function clearAccount(string $username): void
    {
        $path = $this->store->pathFor('acct:' . $username);
        if (is_file($path)) {
            unlink($path);
        }
    }
}
