<?php

declare(strict_types=1);

require_once __DIR__ . '/installer/CliPrompt.php';
require_once __DIR__ . '/installer/DbInstaller.php';
require_once __DIR__ . '/installer/GrantGenerator.php';
require_once __DIR__ . '/installer/DemoCatalogData.php';
require_once __DIR__ . '/installer/DemoTransactionSeeder.php';
require_once __DIR__ . '/installer/DemoSeeder.php';

$rootDir = dirname(__DIR__);
$opts = getopt('', ['db::', 'demo', 'print-grants']);
$prompt = new CliPrompt();
$installer = new DbInstaller();
$grants = new GrantGenerator();

$dbName = is_string($opts['db'] ?? null) ? $opts['db'] : $prompt->ask('Target database (ruangmp/ruangmp_test)', 'ruangmp');
if (!in_array($dbName, ['ruangmp', 'ruangmp_test'], true)) {
    fwrite(STDERR, "Invalid database name. Allowed: ruangmp, ruangmp_test\n");
    exit(1);
}

if (isset($opts['print-grants'])) {
    $appUser = $prompt->ask('App DB username', $dbName === 'ruangmp_test' ? 'ruangmp_test_app' : 'ruangmp_app');
    foreach ($grants->statements($dbName, $appUser) as $sql) {
        fwrite(STDOUT, $sql . ";\n");
    }
    exit(0);
}

$host = $prompt->ask('DB host', '127.0.0.1');
$port = (int) $prompt->ask('DB port', '3306');
$user = $prompt->ask('Installer DB user', 'root');
$pass = $prompt->askSecret('Installer DB password');

try {
    $pdo = $installer->connectServer($host, $port, $user, $pass);
    $withDemo = isset($opts['demo']);
    $tableCount = $installer->install($pdo, $rootDir, $dbName, $withDemo);
    foreach ($installer->warnings() as $warn) {
        fwrite(STDOUT, '[WARN] ' . $warn . "\n");
    }
    fwrite(STDOUT, sprintf("Installed %d tables into %s.\n", $tableCount, $dbName));
    if ($withDemo) {
        $adminId = (int) $pdo->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active' ORDER BY id ASC LIMIT 1")->fetchColumn();
        if ($adminId <= 0) {
            throw new RuntimeException('Create an active admin first via php scripts/create-admin.php before running --demo.');
        }
        $demoPass = (new DemoSeeder())->seed($pdo, $adminId);
        fwrite(STDOUT, "Demo dataset seeded (15 students, 30 books, 25 loans).\n");
        fwrite(STDOUT, "Demo student usernames: mhs01..mhs15 | Password: " . $demoPass . "\n");
    }
    if ($prompt->confirm('Create or grant least-privilege application user now?')) {
        $appUser = $prompt->ask('App DB username', $dbName === 'ruangmp_test' ? 'ruangmp_test_app' : 'ruangmp_app');
        $appPass = $prompt->askSecret('App DB password (min 12 chars)');
        if (preg_match('/^[a-z0-9_]{3,32}$/', $appUser) !== 1 || strlen($appPass) < 12) {
            throw new InvalidArgumentException('Invalid app DB user or password < 12 chars');
        }
        $pdo->exec(sprintf("CREATE USER IF NOT EXISTS '%s'@'127.0.0.1' IDENTIFIED BY %s", $appUser, $pdo->quote($appPass)));
        foreach ($grants->statements($dbName, $appUser) as $sql) {
            if (str_contains($sql, 'PROCEDURE') && $installer->warnings() !== []) {
                continue;
            }
            $pdo->exec($sql);
        }
        fwrite(STDOUT, "Least-privilege grants applied.\n");
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Setup failed: ' . $e->getMessage() . "\n");
    exit(1);
}
