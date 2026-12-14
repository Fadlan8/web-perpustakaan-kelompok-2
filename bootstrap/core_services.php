<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Container;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Logger;
use App\Middleware\CsrfMiddleware;

return static function (Container $container, Config $config, string $baseDir): void {
    $container->set(Config::class, static fn (): Config => $config);
    $container->set(Database::class, static fn (): Database => new Database((array) $config->get('database', [])));
    $container->set(Session::class, static fn (): Session => new Session());
    $container->set(Csrf::class, static fn (Container $c): Csrf => new Csrf($c->get(Session::class)));
    $container->set(
        View::class,
        static fn (Container $c): View => new View($baseDir . '/app/Views', $c->get(Csrf::class))
    );
    $container->set(
        Logger::class,
        static fn (): Logger => new Logger($baseDir . '/storage/logs/app.log')
    );
    $container->set(
        CsrfMiddleware::class,
        static fn (Container $c): CsrfMiddleware => new CsrfMiddleware($c->get(Csrf::class))
    );
};
