<?php

declare(strict_types=1);

use App\Core\Container;
use App\Core\Database;
use App\Models\Book;
use App\Models\BookReturn;
use App\Models\Fine;
use App\Models\FineQuery;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\LoanExtension;
use App\Models\LoanExtensionQuery;
use App\Models\LoanQuery;
use App\Models\Member;
use App\Models\Notification;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Book\BookStockService;
use App\Services\Fine\FineCalculator;
use App\Services\Fine\FinePaymentService;
use App\Services\Loan\BookReturnService;
use App\Services\Loan\LoanApprovalService;
use App\Services\Loan\LoanCancellationService;
use App\Services\Loan\LoanExpiryService;
use App\Services\Loan\LoanExtensionReviewService;
use App\Services\Loan\LoanExtensionService;
use App\Services\Loan\LoanPickupService;
use App\Services\Loan\LoanRequestService;
use App\Services\Member\MemberEligibilityService;
use App\Validators\ReturnValidator;

return static function (Container $c): void {
    $c->set(LibrarySetting::class, static fn (Container $x): LibrarySetting => new LibrarySetting($x->get(Database::class)));
    $c->set(Loan::class, static fn (Container $x): Loan => new Loan($x->get(Database::class)));
    $c->set(LoanQuery::class, static fn (Container $x): LoanQuery => new LoanQuery($x->get(Database::class)));
    $c->set(LoanExtension::class, static fn (Container $x): LoanExtension => new LoanExtension($x->get(Database::class)));
    $c->set(LoanExtensionQuery::class, static fn (Container $x): LoanExtensionQuery => new LoanExtensionQuery($x->get(Database::class)));
    $c->set(BookReturn::class, static fn (Container $x): BookReturn => new BookReturn($x->get(Database::class)));
    $c->set(Fine::class, static fn (Container $x): Fine => new Fine($x->get(Database::class)));
    $c->set(FineQuery::class, static fn (Container $x): FineQuery => new FineQuery($x->get(Database::class)));
    $c->set(FineCalculator::class, static fn (): FineCalculator => new FineCalculator());
    $c->set(ReturnValidator::class, static fn (): ReturnValidator => new ReturnValidator());
    $c->set(MemberEligibilityService::class, static fn (Container $x): MemberEligibilityService => new MemberEligibilityService(
        $x->get(Loan::class), $x->get(Fine::class), $x->get(LibrarySetting::class)
    ));
    $c->set(LoanExpiryService::class, static fn (Container $x): LoanExpiryService => new LoanExpiryService(
        $x->get(Database::class), $x->get(Member::class), $x->get(Book::class),
        $x->get(Loan::class), $x->get(Notification::class), $x->get(AuditService::class)
    ));
    $c->set(LoanRequestService::class, static fn (Container $x): LoanRequestService => new LoanRequestService(
        $x->get(Database::class), $x->get(Member::class), $x->get(Book::class), $x->get(Loan::class),
        $x->get(User::class), $x->get(BookStockService::class), $x->get(MemberEligibilityService::class),
        $x->get(Notification::class), $x->get(AuditService::class)
    ));
    $c->set(LoanApprovalService::class, static fn (Container $x): LoanApprovalService => new LoanApprovalService(
        $x->get(Database::class), $x->get(Member::class), $x->get(Book::class), $x->get(Loan::class),
        $x->get(BookStockService::class), $x->get(MemberEligibilityService::class),
        $x->get(Notification::class), $x->get(AuditService::class)
    ));
    $c->set(LoanPickupService::class, static fn (Container $x): LoanPickupService => new LoanPickupService(
        $x->get(Database::class), $x->get(Member::class), $x->get(Book::class), $x->get(Loan::class),
        $x->get(MemberEligibilityService::class), $x->get(Notification::class), $x->get(AuditService::class)
    ));
    $c->set(LoanCancellationService::class, static fn (Container $x): LoanCancellationService => new LoanCancellationService(
        $x->get(Database::class), $x->get(Member::class), $x->get(Book::class), $x->get(Loan::class),
        $x->get(Notification::class), $x->get(AuditService::class)
    ));
    $c->set(LoanExtensionService::class, static fn (Container $x): LoanExtensionService => new LoanExtensionService(
        $x->get(Database::class), $x->get(Member::class), $x->get(Book::class), $x->get(Loan::class),
        $x->get(LoanExtension::class), $x->get(User::class), $x->get(LibrarySetting::class),
        $x->get(MemberEligibilityService::class), $x->get(Notification::class), $x->get(AuditService::class)
    ));
    $c->set(LoanExtensionReviewService::class, static fn (Container $x): LoanExtensionReviewService => new LoanExtensionReviewService(
        $x->get(Database::class), $x->get(Member::class), $x->get(Book::class), $x->get(Loan::class),
        $x->get(LoanExtension::class), $x->get(LibrarySetting::class), $x->get(LoanExtensionService::class),
        $x->get(Notification::class), $x->get(AuditService::class)
    ));
    $c->set(BookReturnService::class, static fn (Container $x): BookReturnService => new BookReturnService(
        $x->get(Database::class), $x->get(Member::class), $x->get(Book::class), $x->get(Loan::class),
        $x->get(LoanExtension::class), $x->get(BookReturn::class), $x->get(Fine::class),
        $x->get(FineCalculator::class), $x->get(ReturnValidator::class),
        $x->get(Notification::class), $x->get(AuditService::class)
    ));
    $c->set(FinePaymentService::class, static fn (Container $x): FinePaymentService => new FinePaymentService(
        $x->get(Database::class), $x->get(Member::class), $x->get(Loan::class),
        $x->get(Fine::class), $x->get(Notification::class), $x->get(AuditService::class)
    ));
};
