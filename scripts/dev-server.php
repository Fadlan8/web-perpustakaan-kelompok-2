<?php

declare(strict_types=1);

$uriPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$publicDir = dirname(__DIR__) . '/public';
$file = realpath($publicDir . $uriPath);

if ($uriPath !== '/' && $file !== false && str_starts_with($file, $publicDir . DIRECTORY_SEPARATOR) && is_file($file)) {
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $types = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'woff2' => 'font/woff2',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
    ];
    if (isset($types[$ext])) {
        header('Content-Type: ' . $types[$ext]);
        header('Cache-Control: public, max-age=86400, immutable');
        header('Content-Length: ' . (string) filesize($file));
        readfile($file);
        return true;
    }
}

require $publicDir . '/index.php';
return true;
