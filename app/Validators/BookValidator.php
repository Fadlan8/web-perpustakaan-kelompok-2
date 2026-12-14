<?php

declare(strict_types=1);

namespace App\Validators;

use App\Core\Validator;
use App\Exceptions\ValidationException;
use App\Models\Category;

final class BookValidator
{
    public function __construct(private Category $categoryModel)
    {
    }

    public function validate(array $input, ?int $currentCategoryId = null): array
    {
        $v = new Validator();
        $catId = (int) ($input['category_id'] ?? 0);
        $title = trim((string) ($input['title'] ?? ''));
        $author = trim((string) ($input['author'] ?? ''));
        $publisher = trim((string) ($input['publisher'] ?? ''));
        $isbn = trim((string) ($input['isbn'] ?? ''));
        $yearRaw = trim((string) ($input['publication_year'] ?? ''));
        $stockRaw = trim((string) ($input['total_stock'] ?? ''));
        $desc = trim((string) ($input['description'] ?? ''));
        $maxYear = (int) gmdate('Y') + 1;
        $year = ctype_digit($yearRaw) ? (int) $yearRaw : 0;
        $stock = ctype_digit($stockRaw) ? (int) $stockRaw : -1;

        $v->required('title', $title, 'Judul buku');
        $v->maxLen('title', $title, 255, 'Judul buku');
        $v->required('author', $author, 'Penulis');
        $v->maxLen('author', $author, 180, 'Penulis');
        $v->maxLen('publisher', $publisher, 180, 'Penerbit');
        $v->maxLen('isbn', $isbn, 20, 'ISBN');
        $v->intRange('publication_year', $year, 1000, $maxYear, 'Tahun terbit');
        $v->intRange('total_stock', $stock, 0, 100000, 'Total stok');
        $cat = $catId > 0 ? $this->categoryModel->findById($catId) : null;
        $allowExistingInactive = $currentCategoryId !== null && $catId === $currentCategoryId;
        if ($cat === null || ((int) $cat['is_active'] !== 1 && !$allowExistingInactive)) {
            $v->addError('category_id', 'Kategori tidak valid atau nonaktif.');
        }
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        return [
            'category_id' => $catId,
            'title' => $title,
            'author' => $author,
            'publisher' => $publisher !== '' ? $publisher : null,
            'isbn' => $isbn !== '' ? $isbn : null,
            'publication_year' => $year,
            'description' => $desc !== '' ? $desc : null,
            'total_stock' => $stock,
        ];
    }
}
