<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Validator;
use App\Exceptions\DomainException;
use App\Exceptions\ValidationException;
use App\Helpers\DateTimeHelper;
use App\Models\User;
use App\Services\Audit\AuditService;
use Throwable;

final class PasswordService
{
    public function __construct(
        private Database $db,
        private User $userModel,
        private Auth $auth,
        private Csrf $csrf,
        private AuditService $audit
    ) {
    }

    public function changePassword(
        array $user,
        string $currentPassword,
        string $newPassword,
        string $confirmPassword,
        bool $forced
    ): void {
        if ($forced && $this->auth->isTempPasswordExpired($user)) {
            $this->auth->logout();
            throw new DomainException('Kata sandi sementara telah kedaluwarsa. Hubungi admin.', 403);
        }
        $v = new Validator();
        if ($currentPassword === '' || !password_verify($currentPassword, (string) $user['password_hash'])) {
            $v->addError('current_password', 'Kata sandi saat ini salah.');
        }
        if (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
            $v->addError('new_password', 'Kata sandi baru harus 8 hingga 72 karakter.');
        }
        if ($newPassword === $currentPassword && $newPassword !== '') {
            $v->addError('new_password', 'Kata sandi baru harus berbeda dari kata sandi saat ini.');
        }
        if ($newPassword !== $confirmPassword) {
            $v->addError('password_confirmation', 'Konfirmasi kata sandi baru tidak cocok.');
        }
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        $this->db->beginTransaction();
        try {
            $newVersion = $this->userModel->updatePassword(
                (int) $user['id'],
                password_hash($newPassword, PASSWORD_DEFAULT),
                0,
                DateTimeHelper::nowUtc()
            );
            $this->audit->record((int) $user['id'], 'auth.password.changed', 'user', (int) $user['id']);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        $this->auth->updateSessionVersion($newVersion);
        $this->csrf->rotate();
    }
}
