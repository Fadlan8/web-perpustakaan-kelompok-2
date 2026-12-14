<?php

use App\Helpers\DateTimeHelper;
use App\Helpers\FormatHelper;

$id = (int) $loan['id'];
?>
<?= $view->partial('components/breadcrumb', ['items' => [
    ['label' => 'Peminjaman', 'url' => '/admin/loans'],
    ['label' => $loan['loan_code']],
]]) ?>
<?= $view->partial('components/page-header', [
    'title' => $loan['loan_code'] . ' — ' . $loan['book_title'],
    'subtitle' => 'Peminjam: ' . $loan['member_name'] . ' (' . $loan['nim'] . ')',
]) ?>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="rmp-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="section-title mb-0">Detail Transaksi</h2>
                <?= $view->partial('components/status-badge', ['status' => $effectiveStatus]) ?>
            </div>
            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted">Buku</dt><dd class="col-sm-8"><?= $view->e($loan['book_title'] . ' (' . $loan['book_code'] . ')') ?></dd>
                <dt class="col-sm-4 text-muted">Diajukan</dt><dd class="col-sm-8"><?= $view->e(DateTimeHelper::toWib($loan['requested_at'])) ?></dd>
                <dt class="col-sm-4 text-muted">Disetujui</dt><dd class="col-sm-8"><?= $view->e(DateTimeHelper::toWib($loan['approved_at'])) ?></dd>
                <dt class="col-sm-4 text-muted">Batas Pengambilan</dt><dd class="col-sm-8"><?= $view->e(DateTimeHelper::toWib($loan['pickup_deadline'])) ?></dd>
                <dt class="col-sm-4 text-muted">Tanggal Pinjam</dt><dd class="col-sm-8"><?= $view->e(DateTimeHelper::toWib($loan['borrowed_at'])) ?></dd>
                <dt class="col-sm-4 text-muted">Jatuh Tempo</dt><dd class="col-sm-8"><?= $view->e(DateTimeHelper::toWib($loan['due_at'])) ?></dd>
                <dt class="col-sm-4 text-muted">Ditutup</dt><dd class="col-sm-8"><?= $view->e(DateTimeHelper::toWib($loan['closed_at'])) ?></dd>
                <dt class="col-sm-4 text-muted">Tarif Snapshot</dt>
                <dd class="col-sm-8">
                    <?= $loan['daily_fine_rate'] !== null
                        ? $view->e(FormatHelper::rupiah((int) $loan['daily_fine_rate']) . '/hari')
                        : '-' ?>
                </dd>
            </dl>
            <?php if (!empty($estimate['is_overdue'])): ?>
                <div class="alert alert-danger mt-3 mb-0 small">
                    Terlambat <?= (int) $estimate['late_days'] ?> hari penuh · Estimasi denda:
                    <strong><?= $view->e(FormatHelper::rupiah((int) $estimate['amount'])) ?></strong>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($fines !== []): ?>
            <div class="rmp-card p-4">
                <h2 class="section-title mb-3">Tagihan Denda Terkait</h2>
                <?php foreach ($fines as $f): ?>
                    <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-2">
                        <span><?= $view->e(ucfirst($f['type']) . ' — ' . FormatHelper::rupiah((int) $f['amount'])) ?></span>
                        <div class="d-flex align-items-center gap-2">
                            <?= $view->partial('components/status-badge', ['status' => $f['status']]) ?>
                            <a href="/admin/fines/<?= (int) $f['id'] ?>" class="btn btn-outline-forest btn-sm">Lihat</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <div class="col-lg-5">
        <div class="rmp-card p-4 d-flex flex-column gap-3">
            <h2 class="section-title mb-0">Tindakan Petugas</h2>
            <?php if ($effectiveStatus === 'pending'): ?>
                <form method="post" action="/admin/loans/<?= $id ?>/approve" class="m-0">
                    <?= $view->csrfField() ?>
                    <button type="submit" class="btn btn-forest w-100">Setujui & Reservasi Buku</button>
                </form>
                <form method="post" action="/admin/loans/<?= $id ?>/reject" class="border-top pt-3">
                    <?= $view->csrfField() ?>
                    <label for="loanRej" class="form-label fw-semibold small">Tolak Pengajuan</label>
                    <input type="text" class="form-control mb-2" id="loanRej" name="rejection_reason" placeholder="Alasan wajib diisi" required>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'rejection_reason']) ?>
                    <button type="submit" class="btn btn-soft-danger w-100">Tolak Pengajuan</button>
                </form>
            <?php elseif ($effectiveStatus === 'approved'): ?>
                <form method="post" action="/admin/loans/<?= $id ?>/pickup" class="m-0">
                    <?= $view->csrfField() ?>
                    <button type="submit" class="btn btn-forest w-100">Konfirmasi Serah Terima (Pickup)</button>
                </form>
            <?php elseif (in_array($effectiveStatus, ['borrowed', 'overdue'], true)): ?>
                <a href="/admin/returns/<?= $id ?>" class="btn btn-forest w-100">Proses Pengembalian Buku</a>
            <?php else: ?>
                <p class="text-muted small mb-0">Transaksi berada pada status terminal.</p>
            <?php endif; ?>
            <?php if (in_array($effectiveStatus, ['pending', 'approved'], true)): ?>
                <form method="post" action="/admin/loans/<?= $id ?>/cancel" class="m-0 border-top pt-3">
                    <?= $view->csrfField() ?>
                    <button type="submit" class="btn btn-outline-forest w-100"
                        data-confirm-message="Batalkan transaksi peminjaman ini?">Batalkan Transaksi</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
