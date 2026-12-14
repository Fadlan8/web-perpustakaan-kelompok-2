<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Core\Auth;
use App\Core\Csrf;
use App\Exceptions\HttpException;
use App\Exceptions\ValidationException;
use App\Helpers\DateTimeHelper;
use App\Models\User;
use App\Services\Audit\AuditService;

final class LoginService
{
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function __construct(
        private User $userModel,
        private Auth $auth,
        private Csrf $csrf,
        private RateLimiter $rateLimiter,
        private AuditService $audit
    ) {
    }

    public function attempt(string $rawUsername, string $password, string $ip): string
    {
        $username = strtolower(trim($rawUsername));
        try {
            $this->rateLimiter->check($username !== '' ? $username : '_empty', $ip);
        } catch (HttpException $e) {
            $this->audit->recordSafe(null, 'auth.login.throttled', 'user', null, null, ['route' => '/login']);
            throw $e;
        }
        $user = $username !== '' ? $this->userModel->findByUsername($username) : null;
        $hash = $user !== null ? (string) $user['password_hash'] : self::DUMMY_HASH;
        $valid = $password !== '' && password_verify($password, $hash);
        if (!$valid || $user === null) {
            $this->rateLimiter->recordFailure($username !== '' ? $username : '_empty', $ip);
            $this->audit->recordSafe(null, 'auth.login.failed', 'user', null, null, ['route' => '/login']);
            throw new ValidationException(['credentials' => 'Username atau kata sandi tidak valid.']);
        }
        if ($this->auth->isTempPasswordExpired($user)) {
            $this->audit->recordSafe((int) $user['id'], 'auth.login.temp_expired', 'user', (int) $user['id']);
            throw new ValidationException([
                'credentials' => 'Kata sandi sementara telah kedaluwarsa. Hubungi admin untuk reset ulang.',
            ]);
        }
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $this->userModel->rehashPassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }
        $this->rateLimiter->clearAccount($username);
        $this->userModel->updateLastLogin((int) $user['id'], DateTimeHelper::nowUtc());
        $this->auth->login($user);
        $this->csrf->rotate();
        $this->audit->recordSafe((int) $user['id'], 'auth.login.success', 'user', (int) $user['id']);
        return $this->redirectTarget($user);
    }

    public function redirectTarget(array $user): string
    {
        if ((int) $user['must_change_password'] === 1) {
            return '/change-password';
        }
        if ((string) $user['status'] !== 'active') {
            return '/account-status';
        }
        return (string) $user['role'] === 'admin' ? '/admin/dashboard' : '/student/dashboard';
    }
}
