<?php

declare(strict_types=1);

require_once __DIR__ . '/installer/CliPrompt.php';
require_once __DIR__ . '/installer/DbInstaller.php';

$prompt = new CliPrompt();
$installer = new DbInstaller();

$dbName = $prompt->ask('Target database (ruangmp/ruangmp_test)', 'ruangmp');
if (!in_array($dbName, ['ruangmp', 'ruangmp_test'], true)) {
    fwrite(STDERR, "Invalid database name.\n");
    exit(1);
}

$host = $prompt->ask('DB host', '127.0.0.1');
$port = (int) $prompt->ask('DB port', '3306');
$dbUser = $prompt->ask('DB user', 'root');
$dbPass = $prompt->askSecret('DB password');

$username = strtolower($prompt->ask('Admin username (3-60, [a-z0-9_.-])', 'admin'));
if (preg_match('/^[a-z0-9_.-]{3,60}$/', $username) !== 1) {
    fwrite(STDERR, "Invalid username format.\n");
    exit(1);
}
$displayName = $prompt->ask('Admin display name', 'Administrator Perpus');
$password = $prompt->askSecret('Admin password (8-72 bytes)');
$confirm = $prompt->askSecret('Confirm admin password');

if ($password !== $confirm || strlen($password) < 8 || strlen($password) > 72) {
    fwrite(STDERR, "Password invalid or mismatch.\n");
    exit(1);
}

try {
    $pdo = $installer->connectServer($host, $port, $dbUser, $dbPass);
    $pdo->exec(sprintf('USE `%s`', $dbName));
    $pdo->exec("SET time_zone = '+00:00'");
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $now = gmdate('Y-m-d H:i:s');
    $sql = 'INSERT INTO users (username, display_name, password_hash, role, status, '
        . 'session_version, must_change_password, password_changed_at, created_at, updated_at) '
        . 'VALUES (:u, :d, :h, :r, :s, 1, 0, :pc, :ca, :ua)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'u' => $username, 'd' => $displayName, 'h' => $hash,
        'r' => 'admin', 's' => 'active', 'pc' => $now, 'ca' => $now, 'ua' => $now,
    ]);
    fwrite(STDOUT, "Admin account created.\n");
} catch (Throwable $e) {
    fwrite(STDERR, 'Failed: ' . $e->getMessage() . "\n");
    exit(1);
}
