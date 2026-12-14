<?php

declare(strict_types=1);

use App\Controllers\Auth\AccountStatusController;
use App\Controllers\Auth\HomeController;
use App\Controllers\Auth\LoginController;
use App\Controllers\Auth\LogoutController;
use App\Controllers\Auth\PasswordController;
use App\Controllers\Auth\RegisterController;
use App\Core\Auth;
use App\Core\Container;
use App\Core\Session;
use App\Core\View;
use App\Middleware\ActiveStatusMiddleware;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\ForcePasswordMiddleware;
use App\Middleware\StudentMiddleware;
use App\Models\Notification;
use App\Models\StudyProgram;
use App\Services\Audit\AuditService;
use App\Services\Auth\LoginService;
use App\Services\Auth\PasswordService;
use App\Services\Auth\RegisterService;

return static function (Container $c): void {
    $c->set(AuthMiddleware::class, static fn (Container $x): AuthMiddleware => new AuthMiddleware(
        $x->get(Auth::class),
        $x->get(View::class),
        $x->get(Notification::class)
    ));
    $c->set(ForcePasswordMiddleware::class, static fn (Container $x): ForcePasswordMiddleware => new ForcePasswordMiddleware(
        $x->get(Auth::class)
    ));
    $c->set(ActiveStatusMiddleware::class, static fn (Container $x): ActiveStatusMiddleware => new ActiveStatusMiddleware(
        $x->get(Auth::class)
    ));
    $c->set(AdminMiddleware::class, static fn (Container $x): AdminMiddleware => new AdminMiddleware(
        $x->get(Auth::class),
        $x->get(AuditService::class)
    ));
    $c->set(StudentMiddleware::class, static fn (Container $x): StudentMiddleware => new StudentMiddleware(
        $x->get(Auth::class),
        $x->get(AuditService::class)
    ));
    $c->set(HomeController::class, static fn (Container $x): HomeController => new HomeController(
        $x->get(View::class),
        $x->get(Session::class),
        $x->get(Auth::class),
        $x->get(LoginService::class)
    ));
    $c->set(LoginController::class, static fn (Container $x): LoginController => new LoginController(
        $x->get(View::class),
        $x->get(Session::class),
        $x->get(Auth::class),
        $x->get(LoginService::class)
    ));
    $c->set(RegisterController::class, static fn (Container $x): RegisterController => new RegisterController(
        $x->get(View::class),
        $x->get(Session::class),
        $x->get(Auth::class),
        $x->get(LoginService::class),
        $x->get(RegisterService::class),
        $x->get(StudyProgram::class)
    ));
    $c->set(LogoutController::class, static fn (Container $x): LogoutController => new LogoutController(
        $x->get(View::class),
        $x->get(Session::class),
        $x->get(Auth::class),
        $x->get(AuditService::class)
    ));
    $c->set(AccountStatusController::class, static fn (Container $x): AccountStatusController => new AccountStatusController(
        $x->get(View::class),
        $x->get(Session::class),
        $x->get(Auth::class),
        $x->get(LoginService::class),
        $x->get(AuditService::class)
    ));
    $c->set(PasswordController::class, static fn (Container $x): PasswordController => new PasswordController(
        $x->get(View::class),
        $x->get(Session::class),
        $x->get(Auth::class),
        $x->get(PasswordService::class),
        $x->get(LoginService::class),
        $x->get(AuditService::class)
    ));
};
