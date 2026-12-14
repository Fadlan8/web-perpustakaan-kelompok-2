<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Exceptions\DomainException;
use App\Exceptions\ValidationException;
use App\Services\Member\MemberService;

final class MemberActionController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private MemberService $memberService
    ) {
        parent::__construct($view, $session);
    }

    public function store(Request $request): Response
    {
        $input = $this->collectInput($request, true);
        try {
            $res = $this->memberService->createByAdmin((int) $this->auth->id(), $input);
            $this->session->set('_temp_password_' . $res['member_id'], $res['temp_password']);
            return $this->redirect(
                '/admin/members/' . $res['member_id'],
                'success',
                'Anggota berhasil dibuat dengan status menunggu verifikasi.'
            );
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/admin/members/create', $e->errors(), $input);
        }
    }

    public function update(Request $request, int $id): Response
    {
        $input = $this->collectInput($request, false);
        try {
            $this->memberService->updateByAdmin((int) $this->auth->id(), $id, $input);
            return $this->redirect('/admin/members/' . $id, 'success', 'Data anggota diperbarui.');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/admin/members/' . $id . '/edit', $e->errors(), $input);
        }
    }

    public function delete(Request $request, int $id): Response
    {
        try {
            $this->memberService->deleteUnused((int) $this->auth->id(), $id);
            return $this->redirect('/admin/members', 'success', 'Anggota berhasil dihapus.');
        } catch (DomainException $e) {
            return $this->redirect('/admin/members/' . $id, 'error', $e->getMessage());
        }
    }

    private function collectInput(Request $request, bool $withUsername): array
    {
        $data = [
            'nim' => $request->postString('nim'),
            'full_name' => $request->postString('full_name'),
            'study_program_id' => $request->postString('study_program_id'),
            'address' => $request->postString('address'),
            'phone' => $request->postString('phone'),
        ];
        if ($withUsername) {
            $data['username'] = $request->postString('username');
        }
        return $data;
    }
}
