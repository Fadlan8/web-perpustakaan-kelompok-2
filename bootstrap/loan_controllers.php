<?php

declare(strict_types=1);

use App\Controllers\Admin\BookReturnController;
use App\Controllers\Admin\FineController;
use App\Controllers\Admin\FinePaymentController;
use App\Controllers\Admin\LoanApprovalController;
use App\Controllers\Admin\LoanCancellationController;
use App\Controllers\Admin\LoanController;
use App\Controllers\Admin\LoanExtensionController;
use App\Controllers\Admin\LoanPickupController;
use App\Core\Auth;
use App\Core\Container;
use App\Core\Session;
use App\Core\View;
use App\Models\BookReturn;
use App\Models\Fine;
use App\Models\FineQuery;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\LoanExtension;
use App\Models\LoanExtensionQuery;
use App\Models\LoanQuery;
use App\Services\Audit\AuditService;
use App\Services\Fine\FineCalculator;
use App\Services\Fine\FinePaymentService;
use App\Services\Loan\BookReturnService;
use App\Services\Loan\LoanApprovalService;
use App\Services\Loan\LoanCancellationService;
use App\Services\Loan\LoanExpiryService;
use App\Services\Loan\LoanExtensionReviewService;
use App\Services\Loan\LoanPickupService;

return static function (Container $c): void {
    $c->set(LoanController::class, static fn (Container $x): LoanController => new LoanController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(Loan::class),
        $x->get(LoanQuery::class), $x->get(LoanExtension::class), $x->get(BookReturn::class),
        $x->get(Fine::class), $x->get(FineCalculator::class), $x->get(LoanExpiryService::class), $x->get(AuditService::class)
    ));
    $c->set(LoanApprovalController::class, static fn (Container $x): LoanApprovalController => new LoanApprovalController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(LoanApprovalService::class)
    ));
    $c->set(LoanPickupController::class, static fn (Container $x): LoanPickupController => new LoanPickupController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(LoanPickupService::class)
    ));
    $c->set(LoanCancellationController::class, static fn (Container $x): LoanCancellationController => new LoanCancellationController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(LoanCancellationService::class)
    ));
    $c->set(BookReturnController::class, static fn (Container $x): BookReturnController => new BookReturnController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(Loan::class),
        $x->get(LoanQuery::class), $x->get(FineCalculator::class), $x->get(BookReturnService::class), $x->get(AuditService::class)
    ));
    $c->set(LoanExtensionController::class, static fn (Container $x): LoanExtensionController => new LoanExtensionController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(LoanExtensionQuery::class),
        $x->get(LoanExtensionReviewService::class), $x->get(AuditService::class)
    ));
    $c->set(FineController::class, static fn (Container $x): FineController => new FineController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(Fine::class),
        $x->get(FineQuery::class), $x->get(LibrarySetting::class), $x->get(AuditService::class)
    ));
    $c->set(FinePaymentController::class, static fn (Container $x): FinePaymentController => new FinePaymentController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(FinePaymentService::class)
    ));
};
