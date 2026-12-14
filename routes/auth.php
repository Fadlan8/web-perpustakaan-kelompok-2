<?php

declare(strict_types=1);

use App\Controllers\Auth\AccountStatusController;
use App\Controllers\Auth\HomeController;
use App\Controllers\Auth\LoginController;
use App\Controllers\Auth\LogoutController;
use App\Controllers\Auth\PasswordController;
use App\Controllers\Auth\RegisterController;
use App\Controllers\MediaController;
use App\Core\Router;
use App\Middleware\ActiveStatusMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\ForcePasswordMiddleware;

return static function (Router $router): void {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/login', [LoginController::class, 'show']);
    $router->post('/login', [LoginController::class, 'login']);
    $router->get('/register', [RegisterController::class, 'show']);
    $router->post('/register', [RegisterController::class, 'register']);
    $router->post('/logout', [LogoutController::class, 'logout']);
    $router->get('/account-status', [AccountStatusController::class, 'show'], [AuthMiddleware::class]);
    $router->get('/change-password', [PasswordController::class, 'show'], [AuthMiddleware::class]);
    $router->post('/change-password', [PasswordController::class, 'change'], [AuthMiddleware::class]);
    $router->get(
        '/media/books/:id/cover',
        [MediaController::class, 'cover'],
        [AuthMiddleware::class, ForcePasswordMiddleware::class, ActiveStatusMiddleware::class]
    );
};
