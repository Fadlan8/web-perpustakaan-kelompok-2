<?php

declare(strict_types=1);

use App\Controllers\Admin\AuditLogController;
use App\Controllers\Admin\BookActionController;
use App\Controllers\Admin\BookController;
use App\Controllers\Admin\BookReturnController;
use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\FineController;
use App\Controllers\Admin\FinePaymentController;
use App\Controllers\Admin\LoanApprovalController;
use App\Controllers\Admin\LoanCancellationController;
use App\Controllers\Admin\LoanController;
use App\Controllers\Admin\LoanExtensionController;
use App\Controllers\Admin\LoanPickupController;
use App\Controllers\Admin\MemberActionController;
use App\Controllers\Admin\MemberController;
use App\Controllers\Admin\MemberPasswordController;
use App\Controllers\Admin\MemberVerificationController;
use App\Controllers\Admin\NotificationController;
use App\Controllers\Admin\ProfileController;
use App\Controllers\Admin\ReportController;
use App\Controllers\Admin\SettingController;
use App\Controllers\Admin\StatisticController;
use App\Controllers\Admin\StudyProgramController;
use App\Core\Router;
use App\Middleware\ActiveStatusMiddleware;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\ForcePasswordMiddleware;

return static function (Router $router): void {
    $mw = [
        AuthMiddleware::class,
        ForcePasswordMiddleware::class,
        ActiveStatusMiddleware::class,
        AdminMiddleware::class,
    ];
    $router->get('/admin/dashboard', [DashboardController::class, 'index'], $mw);
    $router->get('/admin/books', [BookController::class, 'index'], $mw);
    $router->get('/admin/books/create', [BookController::class, 'createForm'], $mw);
    $router->post('/admin/books/create', [BookActionController::class, 'store'], $mw);
    $router->get('/admin/books/:id/edit', [BookController::class, 'edit'], $mw);
    $router->post('/admin/books/:id/update', [BookActionController::class, 'update'], $mw);
    $router->post('/admin/books/:id/status', [BookActionController::class, 'status'], $mw);
    $router->post('/admin/books/:id/delete', [BookActionController::class, 'delete'], $mw);
    $router->get('/admin/categories', [CategoryController::class, 'index'], $mw);
    $router->post('/admin/categories/create', [CategoryController::class, 'store'], $mw);
    $router->post('/admin/categories/:id/update', [CategoryController::class, 'update'], $mw);
    $router->post('/admin/categories/:id/status', [CategoryController::class, 'status'], $mw);
    $router->post('/admin/categories/:id/delete', [CategoryController::class, 'delete'], $mw);
    $router->get('/admin/study-programs', [StudyProgramController::class, 'index'], $mw);
    $router->post('/admin/study-programs/create', [StudyProgramController::class, 'store'], $mw);
    $router->post('/admin/study-programs/:id/update', [StudyProgramController::class, 'update'], $mw);
    $router->post('/admin/study-programs/:id/status', [StudyProgramController::class, 'status'], $mw);
    $router->post('/admin/study-programs/:id/delete', [StudyProgramController::class, 'delete'], $mw);
    $router->get('/admin/members', [MemberController::class, 'index'], $mw);
    $router->get('/admin/members/create', [MemberController::class, 'createForm'], $mw);
    $router->post('/admin/members/create', [MemberActionController::class, 'store'], $mw);
    $router->get('/admin/members/:id', [MemberController::class, 'show'], $mw);
    $router->get('/admin/members/:id/edit', [MemberController::class, 'edit'], $mw);
    $router->post('/admin/members/:id/update', [MemberActionController::class, 'update'], $mw);
    $router->post('/admin/members/:id/delete', [MemberActionController::class, 'delete'], $mw);
    $router->post('/admin/members/:id/approve', [MemberVerificationController::class, 'approve'], $mw);
    $router->post('/admin/members/:id/reject', [MemberVerificationController::class, 'reject'], $mw);
    $router->post('/admin/members/:id/status', [MemberVerificationController::class, 'status'], $mw);
    $router->post('/admin/members/:id/reset-password', [MemberPasswordController::class, 'reset'], $mw);
    $router->get('/admin/loans', [LoanController::class, 'index'], $mw);
    $router->get('/admin/loans/:id', [LoanController::class, 'show'], $mw);
    $router->post('/admin/loans/:id/approve', [LoanApprovalController::class, 'approve'], $mw);
    $router->post('/admin/loans/:id/reject', [LoanApprovalController::class, 'reject'], $mw);
    $router->post('/admin/loans/:id/pickup', [LoanPickupController::class, 'confirm'], $mw);
    $router->post('/admin/loans/:id/cancel', [LoanCancellationController::class, 'cancel'], $mw);
    $router->get('/admin/returns', [BookReturnController::class, 'index'], $mw);
    $router->get('/admin/returns/:id', [BookReturnController::class, 'show'], $mw);
    $router->post('/admin/loans/:id/return', [BookReturnController::class, 'confirm'], $mw);
    $router->get('/admin/extensions', [LoanExtensionController::class, 'index'], $mw);
    $router->post('/admin/extensions/:id/approve', [LoanExtensionController::class, 'approve'], $mw);
    $router->post('/admin/extensions/:id/reject', [LoanExtensionController::class, 'reject'], $mw);
    $router->get('/admin/fines', [FineController::class, 'index'], $mw);
    $router->get('/admin/fines/:id', [FineController::class, 'show'], $mw);
    $router->post('/admin/fines/:id/pay', [FinePaymentController::class, 'pay'], $mw);
    $router->get('/admin/statistics', [StatisticController::class, 'index'], $mw);
    $router->get('/admin/reports', [ReportController::class, 'index'], $mw);
    $router->get('/admin/reports/print', [ReportController::class, 'print'], $mw);
    $router->get('/admin/reports/export', [ReportController::class, 'csv'], $mw);
    $router->get('/admin/settings', [SettingController::class, 'index'], $mw);
    $router->post('/admin/settings/update', [SettingController::class, 'update'], $mw);
    $router->get('/admin/audit-logs', [AuditLogController::class, 'index'], $mw);
    $router->get('/admin/audit-logs/:id', [AuditLogController::class, 'show'], $mw);
    $router->get('/admin/profile', [ProfileController::class, 'show'], $mw);
    $router->post('/admin/profile/update', [ProfileController::class, 'update'], $mw);
    $router->post('/admin/profile/password', [ProfileController::class, 'password'], $mw);
    $router->get('/admin/notifications', [NotificationController::class, 'index'], $mw);
    $router->post('/admin/notifications/read', [NotificationController::class, 'read'], $mw);
};
