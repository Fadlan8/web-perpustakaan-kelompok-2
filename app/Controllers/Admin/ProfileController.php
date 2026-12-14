<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Exceptions\ValidationException;
use App\Helpers\DateTimeHelper;
use App\Services\Audit\AuditService;
use App\Services\Auth\PasswordService;

final class ProfileController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Database $db,
        private Auth $auth,
        private PasswordService $passwordService,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function show(Request $request): Response
    {
        $user = $this->auth->user();
        $this->audit->recordSafe((int) $user['id'], 'view.admin.profile');
        return $this->render('admin/profile', [
            'pageTitle' => 'Profil Admin — RUANGMP',
            'activeNav' => '',
            'user' => $user,
        ], 'layouts/admin');
    }

    public function update(Request $request): Response
    {
        $user = $this->auth->user();
        $displayName = $request->postString('display_name');
        $v = new Validator();
        $v->required('display_name', $displayName, 'Nama tampilan');
        $v->maxLen('display_name', $displayName, 120, 'Nama tampilan');
        if ($v->fails()) {
            return $this->redirectWithErrors('/admin/profile', $v->errors(), ['display_name' => $displayName]);
        }
        $this->db->transaction(function () use ($user, $displayName): void {
            $this->db->connection()->prepare(
                'UPDATE users SET display_name = :dn, updated_at = :ua WHERE id = :id'
            )->execute(['dn' => $displayName, 'ua' => DateTimeHelper::nowUtc(), 'id' => (int) $user['id']]);
            $this->audit->record((int) $user['id'], 'admin.profile.updated', 'user', (int) $user['id']);
        });
        return $this->redirect('/admin/profile', 'success', 'Profil admin diperbarui.');
    }

    public function password(Request $request): Response
    {
        try {
            $this->passwordService->changePassword(
                $this->auth->user(),
                $request->postString('current_password', false),
                $request->postString('new_password', false),
                $request->postString('password_confirmation', false),
                false
            );
            return $this->redirect('/admin/profile', 'success', 'Kata sandi berhasil diperbarui.');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/admin/profile', $e->errors());
        }
    }
}
