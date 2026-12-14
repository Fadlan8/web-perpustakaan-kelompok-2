<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    private Session $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    public function token(): string
    {
        $token = $this->session->get('_csrf_token');
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('_csrf_token', $token);
        }
        return $token;
    }

    public function verify(?string $submitted): bool
    {
        $stored = $this->session->get('_csrf_token');
        if (!is_string($stored) || !is_string($submitted) || $submitted === '') {
            return false;
        }
        return hash_equals($stored, $submitted);
    }

    public function rotate(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->session->set('_csrf_token', $token);
        return $token;
    }
}
