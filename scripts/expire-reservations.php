<?php

declare(strict_types=1);

use App\Core\Autoloader;
use App\Core\Config;
use App\Core\Container;
use App\Core\EnvLoader;
use App\Services\Loan\LoanExpiryService;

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
(require $baseDir . '/bootstrap/auth_services.php')($container, $config, $baseDir);
(require $baseDir . '/bootstrap/master_services.php')($container, $config, $baseDir);
(require $baseDir . '/bootstrap/loan_services.php')($container);

$service = $container->get(LoanExpiryService::class);
$expired = $service->expireBatch(100);
fwrite(STDOUT, sprintf("Expired reservations processed: %d\n", $expired));
