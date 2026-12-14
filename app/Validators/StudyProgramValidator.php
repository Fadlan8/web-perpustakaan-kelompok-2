<?php

declare(strict_types=1);

namespace App\Validators;

use App\Core\Validator;
use App\Exceptions\ValidationException;
use App\Models\StudyProgram;

final class StudyProgramValidator
{
    public function __construct(private StudyProgram $programModel)
    {
    }

    public function validate(string $code, string $name, ?int $excludeId = null): array
    {
        $code = strtoupper(trim($code));
        $name = trim($name);
        $v = new Validator();
        $v->regex('code', $code, '/^[A-Z0-9-]{2,20}$/', 'Kode program studi harus 2-20 karakter [A-Z0-9-].');
        $v->required('name', $name, 'Nama program studi');
        $v->maxLen('name', $name, 120, 'Nama program studi');
        if ($code !== '' && $this->programModel->existsByColumn('code', $code, $excludeId)) {
            $v->addError('code', 'Kode program studi sudah digunakan.');
        }
        if ($name !== '' && $this->programModel->existsByColumn('name', $name, $excludeId)) {
            $v->addError('name', 'Nama program studi sudah digunakan.');
        }
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        return ['code' => $code, 'name' => $name];
    }
}
