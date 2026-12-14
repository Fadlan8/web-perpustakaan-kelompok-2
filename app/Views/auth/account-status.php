<?php
$status = (string) ($user['status'] ?? 'pending');
$reason = (string) ($user['rejection_reason'] ?? '');
?>
<div class="text-center">
    <h1 class="font-serif fs-3 fw-bold text-forest mb-2">Status Akun</h1>
    <div class="mb-3">
        <?= $view->partial('components/status-badge', ['status' => $status]) ?>
    </div>
    <?php if ($status === 'pending'): ?>
        <p class="text-muted mb-4">
            Akun <strong><?= $view->e($user['display_name'] ?? '') ?></strong> sedang menunggu verifikasi admin.
            Anda dapat menggunakan katalog dan peminjaman setelah akun disetujui.
        </p>
    <?php elseif ($status === 'rejected'): ?>
        <p class="text-muted mb-2">Pendaftaran akun Anda ditolak oleh admin.</p>
        <?php if ($reason !== ''): ?>
            <div class="alert alert-danger text-start small mb-4">
                <strong>Alasan:</strong> <?= $view->e($reason) ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <p class="text-muted mb-4">
            Akun Anda saat ini berstatus nonaktif. Silakan hubungi petugas perpustakaan untuk informasi lebih lanjut.
        </p>
    <?php endif; ?>
    <form method="post" action="/logout">
        <?= $view->csrfField() ?>
        <button type="submit" class="btn btn-soft-danger w-100">Logout</button>
    </form>
</div>
