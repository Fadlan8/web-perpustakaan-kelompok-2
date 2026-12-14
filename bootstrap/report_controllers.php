<?php

declare(strict_types=1);

use App\Controllers\Admin\AuditLogController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Controllers\Admin\ProfileController as AdminProfileController;
use App\Controllers\Admin\ReportController;
use App\Controllers\Admin\SettingController;
use App\Controllers\Admin\StatisticController;
use App\Controllers\Student\NotificationController as StudentNotificationController;
use App\Core\Auth;
use App\Core\Container;
use App\Core\Database;
use App\Core\Session;
use App\Core\View;
use App\Models\AuditQuery;
use App\Models\Category;
use App\Models\LibrarySetting;
use App\Models\NotificationQuery;
use App\Services\Audit\AuditPurgeService;
use App\Services\Audit\AuditService;
use App\Services\Auth\PasswordService;
use App\Services\Loan\LoanExpiryService;
use App\Services\Notification\NotificationService;
use App\Services\Report\AdminDashboardService;
use App\Services\Report\CsvExportService;
use App\Services\Report\ReportService;
use App\Services\Report\StatisticService;
use App\Services\SettingService;

return static function (Container $c): void {
    $c->set(DashboardController::class, static fn (Container $x): DashboardController => new DashboardController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class),
        $x->get(AdminDashboardService::class), $x->get(LoanExpiryService::class),
        $x->get(NotificationService::class), $x->get(AuditPurgeService::class), $x->get(AuditService::class)
    ));
    $c->set(StatisticController::class, static fn (Container $x): StatisticController => new StatisticController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class),
        $x->get(StatisticService::class), $x->get(AuditService::class)
    ));
    $c->set(ReportController::class, static fn (Container $x): ReportController => new ReportController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class),
        $x->get(ReportService::class), $x->get(CsvExportService::class),
        $x->get(Category::class), $x->get(AuditService::class)
    ));
    $c->set(SettingController::class, static fn (Container $x): SettingController => new SettingController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class),
        $x->get(LibrarySetting::class), $x->get(SettingService::class), $x->get(AuditService::class)
    ));
    $c->set(AuditLogController::class, static fn (Container $x): AuditLogController => new AuditLogController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class),
        $x->get(AuditQuery::class), $x->get(AuditPurgeService::class), $x->get(AuditService::class)
    ));
    $c->set(AdminProfileController::class, static fn (Container $x): AdminProfileController => new AdminProfileController(
        $x->get(View::class), $x->get(Session::class), $x->get(Database::class),
        $x->get(Auth::class), $x->get(PasswordService::class), $x->get(AuditService::class)
    ));
    $c->set(AdminNotificationController::class, static fn (Container $x): AdminNotificationController => new AdminNotificationController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class),
        $x->get(NotificationQuery::class), $x->get(NotificationService::class), $x->get(AuditService::class)
    ));
    $c->set(StudentNotificationController::class, static fn (Container $x): StudentNotificationController => new StudentNotificationController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class),
        $x->get(NotificationQuery::class), $x->get(NotificationService::class), $x->get(AuditService::class)
    ));
};
