<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    public function start(bool $isHttps): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('RUANGMPSESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION = [];
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
        session_destroy();
    }

    public function isExpired(int $idleMinutes, int $maxHours): bool
    {
        $now = time();
        $issued = (int) ($this->get('issued_at') ?? 0);
        $last = (int) ($this->get('last_activity') ?? 0);
        if ($issued <= 0 || $last <= 0) {
            return true;
        }
        return ($now - $last) >= ($idleMinutes * 60) || ($now - $issued) >= ($maxHours * 3600);
    }

    public function touch(): void
    {
        $this->set('last_activity', time());
    }
}
