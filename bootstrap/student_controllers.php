<?php

declare(strict_types=1);

use App\Controllers\Student\CatalogController;
use App\Controllers\Student\DashboardController;
use App\Controllers\Student\FineController;
use App\Controllers\Student\LoanActionController;
use App\Controllers\Student\LoanController;
use App\Controllers\Student\LoanExtensionController;
use App\Controllers\Student\ProfileController;
use App\Core\Auth;
use App\Core\Container;
use App\Core\Database;
use App\Core\Session;
use App\Core\View;
use App\Models\Book;
use App\Models\BookQuery;
use App\Models\BookReturn;
use App\Models\Category;
use App\Models\Fine;
use App\Models\FineQuery;
use App\Models\Loan;
use App\Models\LoanExtension;
use App\Models\LoanQuery;
use App\Models\Member;
use App\Models\MemberAdmin;
use App\Services\Audit\AuditService;
use App\Services\Auth\PasswordService;
use App\Services\Book\BookStockService;
use App\Services\Fine\FineCalculator;
use App\Services\Loan\LoanCancellationService;
use App\Services\Loan\LoanExpiryService;
use App\Services\Loan\LoanExtensionService;
use App\Services\Loan\LoanRequestService;
use App\Services\Member\MemberEligibilityService;
use App\Validators\MemberValidator;

return static function (Container $c): void {
    $c->set(DashboardController::class, static fn (Container $x): DashboardController => new DashboardController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(Member::class),
        $x->get(LoanQuery::class), $x->get(Fine::class), $x->get(BookQuery::class),
        $x->get(BookStockService::class), $x->get(MemberEligibilityService::class), $x->get(AuditService::class)
    ));
    $c->set(CatalogController::class, static fn (Container $x): CatalogController => new CatalogController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(Book::class),
        $x->get(BookQuery::class), $x->get(Category::class), $x->get(Member::class), $x->get(Loan::class),
        $x->get(BookStockService::class), $x->get(MemberEligibilityService::class),
        $x->get(LoanExpiryService::class), $x->get(AuditService::class)
    ));
    $c->set(ProfileController::class, static fn (Container $x): ProfileController => new ProfileController(
        $x->get(View::class), $x->get(Session::class), $x->get(Database::class), $x->get(Auth::class),
        $x->get(Member::class), $x->get(MemberAdmin::class), $x->get(MemberValidator::class),
        $x->get(PasswordService::class), $x->get(AuditService::class)
    ));
    $c->set(LoanController::class, static fn (Container $x): LoanController => new LoanController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(Member::class),
        $x->get(Loan::class), $x->get(LoanQuery::class), $x->get(LoanExtension::class), $x->get(BookReturn::class),
        $x->get(Fine::class), $x->get(FineCalculator::class), $x->get(LoanExpiryService::class), $x->get(AuditService::class)
    ));
    $c->set(LoanActionController::class, static fn (Container $x): LoanActionController => new LoanActionController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(Member::class),
        $x->get(LoanRequestService::class), $x->get(LoanCancellationService::class)
    ));
    $c->set(LoanExtensionController::class, static fn (Container $x): LoanExtensionController => new LoanExtensionController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(LoanExtensionService::class)
    ));
    $c->set(FineController::class, static fn (Container $x): FineController => new FineController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(Member::class),
        $x->get(Fine::class), $x->get(FineQuery::class), $x->get(FineCalculator::class), $x->get(AuditService::class)
    ));
};
