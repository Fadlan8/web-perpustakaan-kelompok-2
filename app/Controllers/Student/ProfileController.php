<?php

declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Exceptions\HttpException;
use App\Exceptions\ValidationException;
use App\Helpers\DateTimeHelper;
use App\Models\Member;
use App\Models\MemberAdmin;
use App\Services\Audit\AuditService;
use App\Services\Auth\PasswordService;
use App\Validators\MemberValidator;

final class ProfileController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Database $db,
        private Auth $auth,
        private Member $memberModel,
        private MemberAdmin $memberAdmin,
        private MemberValidator $validator,
        private PasswordService $passwordService,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function show(Request $request): Response
    {
        $user = $this->auth->user();
        $member = $this->requireMember((int) $user['id']);
        $this->audit->recordSafe((int) $user['id'], 'view.student.profile');
        return $this->render('student/profile', [
            'pageTitle' => 'Profil Mahasiswa — RUANGMP',
            'activeNav' => 'profile',
            'user' => $user,
            'member' => $member,
        ], 'layouts/student');
    }

    public function update(Request $request): Response
    {
        $user = $this->auth->user();
        $member = $this->requireMember((int) $user['id']);
        $input = [
            'full_name' => $request->postString('full_name'),
            'address' => $request->postString('address'),
            'phone' => $request->postString('phone'),
        ];
        try {
            $clean = $this->validator->validateSelfProfile($input);
            $this->db->transaction(function () use ($user, $member, $clean): void {
                $this->memberAdmin->updateSelfProfile(
                    (int) $member['id'], (int) $user['id'],
                    $clean['full_name'], $clean['address'], $clean['phone'], DateTimeHelper::nowUtc()
                );
                $this->audit->record((int) $user['id'], 'student.profile.updated', 'member', (int) $member['id']);
            });
            return $this->redirect('/student/profile', 'success', 'Profil berhasil diperbarui.');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/student/profile', $e->errors(), $input);
        }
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
            return $this->redirect('/student/profile', 'success', 'Kata sandi berhasil diperbarui.');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/student/profile', $e->errors());
        }
    }

    private function requireMember(int $userId): array
    {
        $member = $this->memberModel->findByUserId($userId);
        if ($member === null) {
            throw new HttpException(403, 'Profil anggota tidak ditemukan.');
        }
        return $member;
    }
}
