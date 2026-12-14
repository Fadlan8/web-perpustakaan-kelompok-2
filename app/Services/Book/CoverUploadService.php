<?php

declare(strict_types=1);

namespace App\Services\Book;

use App\Exceptions\ValidationException;
use finfo;

final class CoverUploadService
{
    private const MAX_DIM = 6000;

    public function __construct(private string $uploadDir, private int $maxBytes)
    {
    }

    public function store(?array $file): ?string
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new ValidationException(['cover' => 'Gagal mengunggah sampul buku.']);
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new ValidationException(['cover' => 'Berkas unggahan tidak valid.']);
        }
        $size = filesize($tmp);
        if ($size === false || $size <= 0 || $size > $this->maxBytes) {
            throw new ValidationException(['cover' => 'Ukuran sampul maksimal 5 MB.']);
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
            throw new ValidationException(['cover' => 'Format sampul harus JPG, JPEG, atau PNG.']);
        }
        $info = getimagesize($tmp);
        if ($info === false || $info[0] <= 0 || $info[1] <= 0 || $info[0] > self::MAX_DIM || $info[1] > self::MAX_DIM) {
            throw new ValidationException(['cover' => 'Dimensi gambar tidak valid atau terlalu besar.']);
        }
        $ext = $mime === 'image/png' ? 'png' : 'jpg';
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest = rtrim($this->uploadDir, '/\\') . '/' . $filename;
        $this->saveSafeImage($tmp, $dest, $mime);
        return $filename;
    }

    public function deleteFile(?string $filename): void
    {
        $path = $this->resolveExisting($filename);
        if ($path !== null) {
            unlink($path);
        }
    }

    public function resolveExisting(?string $filename): ?string
    {
        if ($filename === null || $filename === '' || preg_match('/^[a-f0-9]{32}\.(jpg|png)$/', $filename) !== 1) {
            return null;
        }
        $base = realpath($this->uploadDir);
        $target = realpath(rtrim($this->uploadDir, '/\\') . '/' . basename($filename));
        if ($base === false || $target === false || !str_starts_with($target, $base . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return is_file($target) ? $target : null;
    }

    private function saveSafeImage(string $tmp, string $dest, string $mime): void
    {
        if (extension_loaded('gd')) {
            $img = $mime === 'image/png' ? imagecreatefrompng($tmp) : imagecreatefromjpeg($tmp);
            if ($img === false) {
                throw new ValidationException(['cover' => 'Berkas gambar tidak dapat diproses.']);
            }
            $ok = $mime === 'image/png' ? imagepng($img, $dest, 6) : imagejpeg($img, $dest, 88);
            imagedestroy($img);
            if (!$ok) {
                throw new ValidationException(['cover' => 'Gagal menyimpan gambar sampul.']);
            }
            return;
        }
        if (!move_uploaded_file($tmp, $dest)) {
            throw new ValidationException(['cover' => 'Gagal menyimpan berkas sampul.']);
        }
    }
}
