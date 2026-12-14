<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Exceptions\ValidationException;
use App\Models\LibrarySetting;
use App\Services\Audit\AuditService;
use App\Services\SettingService;

final class SettingController extends Controller
{
    public function __construct(
        View $view,
        Session $session,
        private Auth $auth,
        private LibrarySetting $settingModel,
        private SettingService $settingService,
        private AuditService $audit
    ) {
        parent::__construct($view, $session);
    }

    public function index(Request $request): Response
    {
        $this->audit->recordSafe((int) $this->auth->id(), 'view.admin.settings');
        return $this->render('admin/settings/index', [
            'pageTitle' => 'Pengaturan Kebijakan — RUANGMP',
            'activeNav' => 'settings',
            'settings' => $this->settingModel->getAll(),
        ], 'layouts/admin');
    }

    public function update(Request $request): Response
    {
        $input = [
            'max_active_loans' => $request->postString('max_active_loans'),
            'loan_duration_days' => $request->postString('loan_duration_days'),
            'pickup_deadline_hours' => $request->postString('pickup_deadline_hours'),
            'daily_fine_amount' => $request->postString('daily_fine_amount'),
            'max_loan_extensions' => $request->postString('max_loan_extensions'),
            'extension_duration_days' => $request->postString('extension_duration_days'),
            'block_unpaid_fines' => $request->postString('block_unpaid_fines'),
        ];
        try {
            $this->settingService->update((int) $this->auth->id(), $input);
            return $this->redirect('/admin/settings', 'success', 'Pengaturan peminjaman berhasil disimpan.');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors('/admin/settings', $e->errors(), $input);
        }
    }
}
