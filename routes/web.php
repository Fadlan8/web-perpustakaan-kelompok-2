<?php

declare(strict_types=1);

use App\Core\Router;

return static function (Router $router): void {
    (require __DIR__ . '/auth.php')($router);
    (require __DIR__ . '/admin.php')($router);
    (require __DIR__ . '/student.php')($router);
};
