<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Container;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\Logger;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\Notification;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Auth\LoginService;
use App\Services\Auth\PasswordService;
use App\Services\Auth\RateLimiter;
use App\Services\Auth\RateLimitStore;
use App\Services\Auth\RegisterService;
use App\Validators\RegisterValidator;

return static function (Container $c, Config $config, string $baseDir): void {
    $c->set(User::class, static fn (Container $x): User => new User($x->get(Database::class)));
    $c->set(Member::class, static fn (Container $x): Member => new Member($x->get(Database::class)));
    $c->set(StudyProgram::class, static fn (Container $x): StudyProgram => new StudyProgram($x->get(Database::class)));
    $c->set(AuditLog::class, static fn (Container $x): AuditLog => new AuditLog($x->get(Database::class)));
    $c->set(Notification::class, static fn (Container $x): Notification => new Notification($x->get(Database::class)));
    $c->set(AuditService::class, static fn (Container $x): AuditService => new AuditService(
        $x->get(AuditLog::class),
        $x->get(Logger::class)
    ));
    $c->set(Auth::class, static fn (Container $x): Auth => new Auth(
        $x->get(Session::class),
        $x->get(User::class),
        $config
    ));
    $c->set(RateLimitStore::class, static fn (): RateLimitStore => new RateLimitStore(
        $baseDir . '/storage/cache/rate-limit',
        (string) $config->get('app.key', '')
    ));
    $c->set(RateLimiter::class, static fn (Container $x): RateLimiter => new RateLimiter(
        $x->get(RateLimitStore::class)
    ));
    $c->set(LoginService::class, static fn (Container $x): LoginService => new LoginService(
        $x->get(User::class),
        $x->get(Auth::class),
        $x->get(Csrf::class),
        $x->get(RateLimiter::class),
        $x->get(AuditService::class)
    ));
    $c->set(RegisterValidator::class, static fn (Container $x): RegisterValidator => new RegisterValidator(
        $x->get(User::class),
        $x->get(Member::class),
        $x->get(StudyProgram::class)
    ));
    $c->set(RegisterService::class, static fn (Container $x): RegisterService => new RegisterService(
        $x->get(Database::class),
        $x->get(User::class),
        $x->get(Member::class),
        $x->get(Notification::class),
        $x->get(RegisterValidator::class),
        $x->get(AuditService::class)
    ));
    $c->set(PasswordService::class, static fn (Container $x): PasswordService => new PasswordService(
        $x->get(Database::class),
        $x->get(User::class),
        $x->get(Auth::class),
        $x->get(Csrf::class),
        $x->get(AuditService::class)
    ));
};
