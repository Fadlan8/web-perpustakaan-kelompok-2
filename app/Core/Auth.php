<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;
use DateTimeImmutable;
use DateTimeZone;

final class Auth
{
    private ?array $cachedUser = null;
    private bool $resolved = false;

    public function __construct(
        private Session $session,
        private User $userModel,
        private Config $config
    ) {
    }

    public function user(): ?array
    {
        if ($this->resolved) {
            return $this->cachedUser;
        }
        $this->resolved = true;
        $userId = (int) ($this->session->get('user_id') ?? 0);
        $sessionVersion = (int) ($this->session->get('session_version') ?? 0);
        if ($userId <= 0 || $sessionVersion <= 0) {
            return null;
        }
        $idle = (int) $this->config->get('security.session_idle_minutes', 30);
        $max = (int) $this->config->get('security.session_max_hours', 8);
        if ($this->session->isExpired($idle, $max)) {
            $this->session->destroy();
            return null;
        }
        $user = $this->userModel->findById($userId);
        if ($user === null || (int) $user['session_version'] !== $sessionVersion) {
            $this->session->destroy();
            return null;
        }
        $this->session->touch();
        $this->cachedUser = $user;
        return $this->cachedUser;
    }

    public function id(): ?int
    {
        $u = $this->user();
        return $u !== null ? (int) $u['id'] : null;
    }

    public function role(): ?string
    {
        $u = $this->user();
        return $u !== null ? (string) $u['role'] : null;
    }

    public function isTempPasswordExpired(array $user): bool
    {
        if ((int) $user['must_change_password'] !== 1) {
            return false;
        }
        $hours = (int) $this->config->get('security.temp_password_hours', 24);
        $changedAt = new DateTimeImmutable((string) $user['password_changed_at'], new DateTimeZone('UTC'));
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        return $now->getTimestamp() >= ($changedAt->getTimestamp() + ($hours * 3600));
    }

    public function login(array $user): void
    {
        $this->session->regenerate();
        $now = time();
        $this->session->set('user_id', (int) $user['id']);
        $this->session->set('session_version', (int) $user['session_version']);
        $this->session->set('issued_at', $now);
        $this->session->set('last_activity', $now);
        $this->cachedUser = $user;
        $this->resolved = true;
    }

    public function updateSessionVersion(int $version): void
    {
        $this->session->regenerate();
        $this->session->set('session_version', $version);
        $this->resolved = false;
    }

    public function logout(): void
    {
        $this->session->destroy();
        $this->cachedUser = null;
        $this->resolved = true;
    }
}
