<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Exceptions\HttpException;
use App\Models\Book;
use App\Services\Book\CoverUploadService;

final class MediaController
{
    public function __construct(
        private Book $bookModel,
        private CoverUploadService $coverService,
        private string $defaultCoverPath
    ) {
    }

    public function cover(Request $request, int $id): Response
    {
        $book = $this->bookModel->findById($id);
        if ($book === null) {
            throw new HttpException(404, 'Sampul buku tidak ditemukan.');
        }
        $path = $this->coverService->resolveExisting($book['cover_path'] ?? null);
        if ($path !== null) {
            $mime = str_ends_with($path, '.png') ? 'image/png' : 'image/jpeg';
            return (new Response())->file($path, $mime);
        }
        if (is_file($this->defaultCoverPath)) {
            return (new Response())->file($this->defaultCoverPath, 'image/svg+xml');
        }
        throw new HttpException(404, 'Sampul tidak tersedia.');
    }
}
