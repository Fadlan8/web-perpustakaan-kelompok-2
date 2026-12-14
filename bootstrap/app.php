<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Autoloader;
use App\Core\Config;
use App\Core\Container;
use App\Core\EnvLoader;
use App\Core\Router;

$baseDir = dirname(__DIR__);

require_once $baseDir . '/app/Core/Autoloader.php';
(new Autoloader($baseDir))->register();

$env = EnvLoader::load($baseDir . '/.env');
$appConfig = (require $baseDir . '/config/app.php')($env, $baseDir);
$dbConfig = (require $baseDir . '/config/database.php')($env);
$secConfig = (require $baseDir . '/config/security.php')($env);

date_default_timezone_set('UTC');

$config = new Config([
    'app' => $appConfig,
    'database' => $dbConfig,
    'security' => $secConfig,
]);

$container = new Container();
(require $baseDir . '/bootstrap/core_services.php')($container, $config, $baseDir);
(require $baseDir . '/bootstrap/auth_services.php')($container, $config, $baseDir);
(require $baseDir . '/bootstrap/auth_controllers.php')($container);
(require $baseDir . '/bootstrap/master_services.php')($container, $config, $baseDir);
(require $baseDir . '/bootstrap/master_controllers.php')($container, $baseDir);
(require $baseDir . '/bootstrap/loan_services.php')($container);
(require $baseDir . '/bootstrap/loan_controllers.php')($container);
(require $baseDir . '/bootstrap/student_controllers.php')($container);
(require $baseDir . '/bootstrap/report_services.php')($container, $baseDir);
(require $baseDir . '/bootstrap/report_controllers.php')($container);

$router = new Router();
(require $baseDir . '/routes/web.php')($router);

return new Application($container, $router);
