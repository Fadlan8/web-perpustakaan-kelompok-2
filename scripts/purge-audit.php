<?php

declare(strict_types=1);

use App\Core\Autoloader;
use App\Core\Config;
use App\Core\Container;
use App\Core\EnvLoader;
use App\Services\Audit\AuditPurgeService;

$baseDir = dirname(__DIR__);
require_once $baseDir . '/app/Core/Autoloader.php';
(new Autoloader($baseDir))->register();

$env = EnvLoader::load($baseDir . '/.env');
date_default_timezone_set('UTC');

$config = new Config([
    'app' => (require $baseDir . '/config/app.php')($env, $baseDir),
    'database' => (require $baseDir . '/config/database.php')($env),
    'security' => (require $baseDir . '/config/security.php')($env),
]);

$container = new Container();
(require $baseDir . '/bootstrap/core_services.php')($container, $config, $baseDir);
(require $baseDir . '/bootstrap/report_services.php')($container, $baseDir);

$service = $container->get(AuditPurgeService::class);
$service->executePurge();
fwrite(STDOUT, "Audit log purge executed.\n");
