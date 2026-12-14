<?php

declare(strict_types=1);

use App\Controllers\Admin\BookActionController;
use App\Controllers\Admin\BookController;
use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\MemberActionController;
use App\Controllers\Admin\MemberController;
use App\Controllers\Admin\MemberPasswordController;
use App\Controllers\Admin\MemberVerificationController;
use App\Controllers\Admin\StudyProgramController;
use App\Controllers\MediaController;
use App\Core\Auth;
use App\Core\Container;
use App\Core\Session;
use App\Core\View;
use App\Models\Book;
use App\Models\BookQuery;
use App\Models\Category;
use App\Models\Member;
use App\Models\MemberQuery;
use App\Models\StudyProgram;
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

return static function (Container $c, string $baseDir): void {
    $c->set(MediaController::class, static fn (Container $x): MediaController => new MediaController(
        $x->get(Book::class),
        $x->get(CoverUploadService::class),
        $baseDir . '/public/assets/images/default-cover.svg'
    ));
    $c->set(CategoryController::class, static fn (Container $x): CategoryController => new CategoryController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class),
        $x->get(Category::class), $x->get(CategoryService::class), $x->get(AuditService::class)
    ));
    $c->set(StudyProgramController::class, static fn (Container $x): StudyProgramController => new StudyProgramController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class),
        $x->get(StudyProgram::class), $x->get(StudyProgramService::class), $x->get(AuditService::class)
    ));
    $c->set(BookController::class, static fn (Container $x): BookController => new BookController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class),
        $x->get(Book::class), $x->get(BookQuery::class), $x->get(Category::class),
        $x->get(BookStockService::class), $x->get(AuditService::class)
    ));
    $c->set(BookActionController::class, static fn (Container $x): BookActionController => new BookActionController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class),
        $x->get(BookService::class), $x->get(BookLifecycleService::class)
    ));
    $c->set(MemberController::class, static fn (Container $x): MemberController => new MemberController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class),
        $x->get(Member::class), $x->get(MemberQuery::class), $x->get(StudyProgram::class),
        $x->get(AuditService::class)
    ));
    $c->set(MemberActionController::class, static fn (Container $x): MemberActionController => new MemberActionController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(MemberService::class)
    ));
    $c->set(MemberVerificationController::class, static fn (Container $x): MemberVerificationController => new MemberVerificationController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(VerificationService::class)
    ));
    $c->set(MemberPasswordController::class, static fn (Container $x): MemberPasswordController => new MemberPasswordController(
        $x->get(View::class), $x->get(Session::class), $x->get(Auth::class), $x->get(MemberPasswordService::class)
    ));
};
