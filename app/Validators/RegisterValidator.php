<?php

declare(strict_types=1);

namespace App\Validators;

use App\Core\Validator;
use App\Exceptions\ValidationException;
use App\Models\Member;
use App\Models\StudyProgram;
use App\Models\User;

final class RegisterValidator
{
    public function __construct(
        private User $userModel,
        private Member $memberModel,
        private StudyProgram $programModel
    ) {
    }

    public function validate(array $input): array
    {
        $v = new Validator();
        $nim = trim((string) ($input['nim'] ?? ''));
        $name = trim((string) ($input['full_name'] ?? ''));
        $programId = (int) ($input['study_program_id'] ?? 0);
        $address = trim((string) ($input['address'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $username = strtolower(trim((string) ($input['username'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        $confirm = (string) ($input['password_confirmation'] ?? '');
        $v->regex('nim', $nim, '/^[A-Za-z0-9-]{3,30}$/', 'NIM harus 3-30 karakter alfanumerik.');
        $v->required('full_name', $name, 'Nama lengkap');
        $v->maxLen('full_name', $name, 120, 'Nama lengkap');
        $v->required('address', $address, 'Alamat');
        $v->maxLen('address', $address, 500, 'Alamat');
        $v->regex('phone', $phone, '/^[0-9+\-\s()]{6,25}$/', 'Nomor telepon harus 6-25 karakter valid.');
        $v->regex('username', $username, '/^[a-z0-9_.-]{3,60}$/', 'Username harus 3-60 karakter [a-z0-9_.-].');
        if (strlen($password) < 8 || strlen($password) > 72) {
            $v->addError('password', 'Kata sandi harus 8 hingga 72 karakter.');
        }
        if ($password !== $confirm) {
            $v->addError('password_confirmation', 'Konfirmasi kata sandi tidak cocok.');
        }
        $program = $programId > 0 ? $this->programModel->findById($programId) : null;
        if ($program === null || (int) $program['is_active'] !== 1) {
            $v->addError('study_program_id', 'Program studi tidak valid atau nonaktif.');
        }
        if ($nim !== '' && $this->memberModel->existsByNim($nim)) {
            $v->addError('nim', 'NIM sudah terdaftar.');
        }
        if ($username !== '' && $this->userModel->existsByUsername($username)) {
            $v->addError('username', 'Username sudah digunakan.');
        }
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        return [
            'nim' => $nim, 'full_name' => $name, 'study_program_id' => $programId,
            'address' => $address, 'phone' => $phone, 'username' => $username, 'password' => $password,
        ];
    }
}
