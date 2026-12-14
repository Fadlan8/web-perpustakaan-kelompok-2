<?php

declare(strict_types=1);

namespace App\Validators;

use App\Core\Validator;
use App\Exceptions\ValidationException;
use App\Models\Category;

final class CategoryValidator
{
    public function __construct(private Category $categoryModel)
    {
    }

    public function validate(string $name, string $description, ?int $excludeId = null): array
    {
        $name = trim($name);
        $desc = trim($description);
        $v = new Validator();
        $v->required('name', $name, 'Nama kategori');
        $v->maxLen('name', $name, 120, 'Nama kategori');
        $v->maxLen('description', $desc, 500, 'Deskripsi');
        if ($name !== '' && $this->categoryModel->existsByName($name, $excludeId)) {
            $v->addError('name', 'Nama kategori sudah ada.');
        }
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        return ['name' => $name, 'description' => $desc !== '' ? $desc : null];
    }
}
