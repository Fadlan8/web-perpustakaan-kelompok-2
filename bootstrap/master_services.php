<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Container;
use App\Core\Database;
use App\Helpers\Logger;
use App\Models\Book;
use App\Models\BookQuery;
use App\Models\Category;
use App\Models\Member;
use App\Models\MemberAdmin;
use App\Models\MemberQuery;
use App\Models\Notification;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Book\BookLifecycleService;
use App\Services\Book\BookService;
use App\Services\Book\BookStockService;
use App\Services\Book\CategoryService;
use App\Services\Book\CoverUploadService;
use App\Services\Member\MemberPasswordService;
use App\Services\Member\MemberService;
use App\Services\Member\StudyProgramService;
use App\Services\Member\VerificationService;
use App\Validators\BookValidator;
use App\Validators\CategoryValidator;
use App\Validators\MemberValidator;
use App\Validators\StudyProgramValidator;

return static function (Container $c, Config $config, string $baseDir): void {
    $c->set(Category::class, static fn (Container $x): Category => new Category($x->get(Database::class)));
    $c->set(Book::class, static fn (Container $x): Book => new Book($x->get(Database::class)));
    $c->set(BookQuery::class, static fn (Container $x): BookQuery => new BookQuery($x->get(Database::class)));
    $c->set(MemberQuery::class, static fn (Container $x): MemberQuery => new MemberQuery($x->get(Database::class)));
    $c->set(MemberAdmin::class, static fn (Container $x): MemberAdmin => new MemberAdmin($x->get(Database::class)));
    $c->set(BookStockService::class, static fn (Container $x): BookStockService => new BookStockService($x->get(Database::class)));
    $c->set(CoverUploadService::class, static fn (): CoverUploadService => new CoverUploadService(
        $baseDir . '/storage/uploads/books',
        (int) $config->get('security.upload_max_size', 5242880)
    ));
    $c->set(BookValidator::class, static fn (Container $x): BookValidator => new BookValidator($x->get(Category::class)));
    $c->set(CategoryValidator::class, static fn (Container $x): CategoryValidator => new CategoryValidator($x->get(Category::class)));
    $c->set(StudyProgramValidator::class, static fn (Container $x): StudyProgramValidator => new StudyProgramValidator($x->get(StudyProgram::class)));
    $c->set(CategoryService::class, static fn (Container $x): CategoryService => new CategoryService(
        $x->get(Database::class), $x->get(Category::class), $x->get(CategoryValidator::class), $x->get(AuditService::class)
    ));
    $c->set(StudyProgramService::class, static fn (Container $x): StudyProgramService => new StudyProgramService(
        $x->get(Database::class), $x->get(StudyProgram::class), $x->get(StudyProgramValidator::class), $x->get(AuditService::class)
    ));
    $c->set(BookLifecycleService::class, static fn (Container $x): BookLifecycleService => new BookLifecycleService(
        $x->get(Database::class), $x->get(Book::class), $x->get(CoverUploadService::class), $x->get(AuditService::class), $x->get(Logger::class)
    ));
    $c->set(BookService::class, static fn (Container $x): BookService => new BookService(
        $x->get(Database::class), $x->get(Book::class), $x->get(BookStockService::class), $x->get(CoverUploadService::class),
        $x->get(BookLifecycleService::class), $x->get(BookValidator::class), $x->get(AuditService::class)
    ));
    $c->set(MemberValidator::class, static fn (Container $x): MemberValidator => new MemberValidator(
        $x->get(User::class), $x->get(Member::class), $x->get(StudyProgram::class)
    ));
    $c->set(MemberService::class, static fn (Container $x): MemberService => new MemberService(
        $x->get(Database::class), $x->get(User::class), $x->get(Member::class), $x->get(MemberAdmin::class),
        $x->get(MemberValidator::class), $x->get(AuditService::class)
    ));
    $c->set(VerificationService::class, static fn (Container $x): VerificationService => new VerificationService(
        $x->get(Database::class), $x->get(Member::class), $x->get(MemberAdmin::class), $x->get(Notification::class), $x->get(AuditService::class)
    ));
    $c->set(MemberPasswordService::class, static fn (Container $x): MemberPasswordService => new MemberPasswordService(
        $x->get(Database::class), $x->get(Member::class), $x->get(User::class), $x->get(Notification::class), $x->get(AuditService::class)
    ));
};
