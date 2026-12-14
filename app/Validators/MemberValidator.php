<?php

declare(strict_types=1);

namespace App\Validators;

use App\Core\Validator;
use App\Exceptions\ValidationException;
use App\Models\Member;
use App\Models\StudyProgram;
use App\Models\User;

final class MemberValidator
{
    public function __construct(
        private User $userModel,
        private Member $memberModel,
        private StudyProgram $programModel
    ) {
    }

    public function validateAdminCreate(array $input): array
    {
        $data = $this->validateBase($input, null, null);
        $username = strtolower(trim((string) ($input['username'] ?? '')));
        $v = new Validator();
        $v->regex('username', $username, '/^[a-z0-9_.-]{3,60}$/', 'Username harus 3-60 karakter [a-z0-9_.-].');
        if ($username !== '' && $this->userModel->existsByUsername($username)) {
            $v->addError('username', 'Username sudah digunakan.');
        }
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        $data['username'] = $username;
        return $data;
    }

    public function validateAdminUpdate(array $input, int $memberId, int $currentProgramId): array
    {
        return $this->validateBase($input, $memberId, $currentProgramId);
    }

    public function validateSelfProfile(array $input): array
    {
        $v = new Validator();
        $name = trim((string) ($input['full_name'] ?? ''));
        $address = trim((string) ($input['address'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $v->required('full_name', $name, 'Nama lengkap');
        $v->maxLen('full_name', $name, 120, 'Nama lengkap');
        $v->required('address', $address, 'Alamat');
        $v->maxLen('address', $address, 500, 'Alamat');
        $v->regex('phone', $phone, '/^[0-9+\-\s()]{6,25}$/', 'Nomor telepon harus 6-25 karakter valid.');
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        return ['full_name' => $name, 'address' => $address, 'phone' => $phone];
    }

    private function validateBase(array $input, ?int $excludeMemberId, ?int $currentProgramId): array
    {
        $v = new Validator();
        $nim = trim((string) ($input['nim'] ?? ''));
        $name = trim((string) ($input['full_name'] ?? ''));
        $progId = (int) ($input['study_program_id'] ?? 0);
        $address = trim((string) ($input['address'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $v->regex('nim', $nim, '/^[A-Za-z0-9-]{3,30}$/', 'NIM harus 3-30 karakter alfanumerik.');
        $v->required('full_name', $name, 'Nama lengkap');
        $v->maxLen('full_name', $name, 120, 'Nama lengkap');
        $v->required('address', $address, 'Alamat');
        $v->maxLen('address', $address, 500, 'Alamat');
        $v->regex('phone', $phone, '/^[0-9+\-\s()]{6,25}$/', 'Nomor telepon harus 6-25 karakter valid.');
        $prog = $progId > 0 ? $this->programModel->findById($progId) : null;
        $allowInactive = $currentProgramId !== null && $progId === $currentProgramId;
        if ($prog === null || ((int) $prog['is_active'] !== 1 && !$allowInactive)) {
            $v->addError('study_program_id', 'Program studi tidak valid atau nonaktif.');
        }
        if ($nim !== '' && $this->memberModel->existsByNim($nim, $excludeMemberId)) {
            $v->addError('nim', 'NIM sudah terdaftar.');
        }
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        return [
            'nim' => $nim,
            'full_name' => $name,
            'study_program_id' => $progId,
            'address' => $address,
            'phone' => $phone,
        ];
    }
}
