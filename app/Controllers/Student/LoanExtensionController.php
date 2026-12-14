<?php

declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Exceptions\DomainException;
use App\Exceptions\ValidationException;
use App\Services\Loan\LoanExtensionService;

final class LoanExtensionController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private LoanExtensionService $extensionService
    ) {
        parent::__construct($view, $session);
    }

    public function request(Request $request, int $id): Response
    {
        try {
            $this->extensionService->request((int) $this->auth->id(), $id, $request->postString('reason'));
            return $this->redirect('/student/loans/' . $id, 'success', 'Permintaan perpanjangan dikirim.');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/student/loans/' . $id, $e->errors());
        } catch (DomainException $e) {
            return $this->redirect('/student/loans/' . $id, 'error', $e->getMessage());
        }
    }
}
