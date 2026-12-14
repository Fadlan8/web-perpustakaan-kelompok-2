<?php

declare(strict_types=1);

use App\Controllers\Student\CatalogController;
use App\Controllers\Student\DashboardController;
use App\Controllers\Student\FineController;
use App\Controllers\Student\LoanActionController;
use App\Controllers\Student\LoanController;
use App\Controllers\Student\LoanExtensionController;
use App\Controllers\Student\NotificationController;
use App\Controllers\Student\ProfileController;
use App\Core\Router;
use App\Middleware\ActiveStatusMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\ForcePasswordMiddleware;
use App\Middleware\StudentMiddleware;

return static function (Router $router): void {
    $mw = [
        AuthMiddleware::class,
        ForcePasswordMiddleware::class,
        ActiveStatusMiddleware::class,
        StudentMiddleware::class,
    ];
    $router->get('/student/dashboard', [DashboardController::class, 'index'], $mw);
    $router->get('/student/catalog', [CatalogController::class, 'index'], $mw);
    $router->get('/student/catalog/:id', [CatalogController::class, 'show'], $mw);
    $router->get('/student/requests', [LoanController::class, 'requests'], $mw);
    $router->post('/student/loans/request', [LoanActionController::class, 'request'], $mw);
    $router->post('/student/loans/:id/cancel', [LoanActionController::class, 'cancel'], $mw);
    $router->get('/student/loans', [LoanController::class, 'index'], $mw);
    $router->get('/student/loans/:id', [LoanController::class, 'show'], $mw);
    $router->post('/student/loans/:id/extend', [LoanExtensionController::class, 'request'], $mw);
    $router->get('/student/history', [LoanController::class, 'history'], $mw);
    $router->get('/student/fines', [FineController::class, 'index'], $mw);
    $router->get('/student/fines/:id', [FineController::class, 'show'], $mw);
    $router->get('/student/profile', [ProfileController::class, 'show'], $mw);
    $router->post('/student/profile/update', [ProfileController::class, 'update'], $mw);
    $router->post('/student/profile/password', [ProfileController::class, 'password'], $mw);
    $router->get('/student/notifications', [NotificationController::class, 'index'], $mw);
    $router->post('/student/notifications/read', [NotificationController::class, 'read'], $mw);
};
