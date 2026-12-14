<?php

declare(strict_types=1);

use App\Core\Container;
use App\Core\Database;
use App\Helpers\Logger;
use App\Models\AuditQuery;
use App\Models\LibrarySetting;
use App\Models\Notification;
use App\Models\NotificationQuery;
use App\Services\Audit\AuditPurgeService;
use App\Services\Audit\AuditService;
use App\Services\Notification\NotificationService;
use App\Services\Report\AdminDashboardService;
use App\Services\Report\CsvExportService;
use App\Services\Report\ReportService;
use App\Services\Report\StatisticService;
use App\Services\SettingService;

return static function (Container $c, string $baseDir): void {
    $c->set(NotificationQuery::class, static fn (Container $x): NotificationQuery => new NotificationQuery($x->get(Database::class)));
    $c->set(AuditQuery::class, static fn (Container $x): AuditQuery => new AuditQuery($x->get(Database::class)));
    $c->set(NotificationService::class, static fn (Container $x): NotificationService => new NotificationService(
        $x->get(Notification::class), $x->get(NotificationQuery::class), $x->get(AuditService::class)
    ));
    $c->set(AuditPurgeService::class, static fn (Container $x): AuditPurgeService => new AuditPurgeService(
        $x->get(Database::class), $x->get(Logger::class), $baseDir . '/storage/cache/audit-purge.lock'
    ));
    $c->set(SettingService::class, static fn (Container $x): SettingService => new SettingService(
        $x->get(Database::class), $x->get(LibrarySetting::class), $x->get(AuditService::class)
    ));
    $c->set(AdminDashboardService::class, static fn (Container $x): AdminDashboardService => new AdminDashboardService(
        $x->get(Database::class)
    ));
    $c->set(StatisticService::class, static fn (Container $x): StatisticService => new StatisticService(
        $x->get(Database::class)
    ));
    $c->set(ReportService::class, static fn (Container $x): ReportService => new ReportService(
        $x->get(Database::class)
    ));
    $c->set(CsvExportService::class, static fn (): CsvExportService => new CsvExportService());
};
