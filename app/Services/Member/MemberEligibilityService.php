<?php

declare(strict_types=1);

namespace App\Services\Member;

use App\Exceptions\DomainException;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Models\Loan;

final class MemberEligibilityService
{
    public function __construct(
        private Loan $loanModel,
        private Fine $fineModel,
        private LibrarySetting $settingModel
    ) {
    }

    public function summary(array $member, string $nowUtc): array
    {
        $policy = $this->settingModel->getPolicy();
        $memberId = (int) $member['id'];
        $activeCount = $this->loanModel->countEffectiveActiveForMember($memberId, $nowUtc);
        $hasUnpaid = $this->fineModel->hasUnpaidForMember($memberId);
        $reasons = [];
        if ((string) $member['user_status'] !== 'active') {
            $reasons[] = 'Akun anggota tidak aktif.';
        }
        if ($policy['block_unpaid_fines'] && $hasUnpaid) {
            $reasons[] = 'Anda masih memiliki tagihan denda yang belum lunas.';
        }
        if ($activeCount >= $policy['max_active_loans']) {
            $reasons[] = sprintf('Batas maksimal %d pinjaman/reservasi aktif telah tercapai.', $policy['max_active_loans']);
        }
        return [
            'eligible' => $reasons === [],
            'reasons' => $reasons,
            'active_count' => $activeCount,
            'max_active_loans' => $policy['max_active_loans'],
            'has_unpaid_fines' => $hasUnpaid,
            'policy' => $policy,
        ];
    }

    public function assertCanRequestOrApprove(array $member, string $nowUtc): array
    {
        $summary = $this->summary($member, $nowUtc);
        if (!$summary['eligible']) {
            throw new DomainException((string) $summary['reasons'][0], 409);
        }
        return $summary['policy'];
    }

    public function assertCanPickup(array $member): void
    {
        $policy = $this->settingModel->getPolicy();
        if ((string) $member['user_status'] !== 'active') {
            throw new DomainException('Akun anggota tidak aktif untuk pengambilan buku.', 409);
        }
        if ($policy['block_unpaid_fines'] && $this->fineModel->hasUnpaidForMember((int) $member['id'])) {
            throw new DomainException('Anggota memiliki denda belum lunas dan tidak dapat mengambil buku.', 409);
        }
    }
}
