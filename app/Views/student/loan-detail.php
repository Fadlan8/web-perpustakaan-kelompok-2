<?php

use App\Helpers\DateTimeHelper;
use App\Helpers\FormatHelper;

$id = (int) $loan['id'];
$canCancel = in_array($effectiveStatus, ['pending', 'approved'], true);
$canExtend = $effectiveStatus === 'borrowed' && $nowUtc <= (string) $loan['due_at'];
?>
<?= $view->partial('components/breadcrumb', ['items' => [
    ['label' => 'Pinjaman', 'url' => '/student/loans'],
    ['label' => $loan['loan_code']],
]]) ?>
<?= $view->partial('components/page-header', [
    'title' => $loan['book_title'],
    'subtitle' => 'Kode Transaksi ' . $loan['loan_code'] . ' · ' . $loan['book_author'],
]) ?>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="rmp-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="section-title mb-0">Informasi Peminjaman</h2>
                <?= $view->partial('components/status-badge', ['status' => $effectiveStatus]) ?>
            </div>
            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted">Diajukan</dt><dd class="col-sm-8"><?= $view->e(DateTimeHelper::toWib($loan['requested_at'])) ?></dd>
                <dt class="col-sm-4 text-muted">Batas Ambil</dt><dd class="col-sm-8"><?= $view->e(DateTimeHelper::toWib($loan['pickup_deadline'])) ?></dd>
                <dt class="col-sm-4 text-muted">Tanggal Pinjam</dt><dd class="col-sm-8"><?= $view->e(DateTimeHelper::toWib($loan['borrowed_at'])) ?></dd>
                <dt class="col-sm-4 text-muted">Jatuh Tempo</dt><dd class="col-sm-8"><?= $view->e(DateTimeHelper::toWib($loan['due_at'])) ?></dd>
                <dt class="col-sm-4 text-muted">Tarif Denda</dt>
                <dd class="col-sm-8">
                    <?= $loan['daily_fine_rate'] !== null
                        ? $view->e(FormatHelper::rupiah((int) $loan['daily_fine_rate']) . '/hari') : '-' ?>
                </dd>
                <?php if (!empty($loan['rejection_reason'])): ?>
                    <dt class="col-sm-4 text-muted">Alasan Ditolak</dt>
                    <dd class="col-sm-8 text-danger"><?= $view->e($loan['rejection_reason']) ?></dd>
                <?php endif; ?>
            </dl>
            <?php if (!empty($estimate['is_overdue'])): ?>
                <div class="alert alert-danger mt-3 mb-0 small">
                    Melewati jatuh tempo. Estimasi denda berjalan:
                    <strong><?= $view->e(FormatHelper::rupiah((int) $estimate['amount'])) ?></strong>
                    (<?= (int) $estimate['late_days'] ?> hari penuh). Tagihan final dihitung saat pengembalian.
                </div>
            <?php endif; ?>
        </div>
        <?php if ($returnRecord !== null || $fines !== []): ?>
            <div class="rmp-card p-4">
                <h2 class="section-title mb-3">Pengembalian & Denda</h2>
                <?php if ($returnRecord !== null): ?>
                    <p class="mb-2">
                        Kondisi: <?= $view->partial('components/status-badge', ['status' => $returnRecord['book_condition']]) ?>
                        · <?= $view->e(DateTimeHelper::toWib($returnRecord['returned_at'])) ?>
                    </p>
                <?php endif; ?>
                <?php foreach ($fines as $f): ?>
                    <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-2">
                        <span><?= $view->e(ucfirst($f['type']) . ' — ' . FormatHelper::rupiah((int) $f['amount'])) ?></span>
                        <a href="/student/fines/<?= (int) $f['id'] ?>" class="btn btn-outline-forest btn-sm">Lihat</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <div class="col-lg-5">
        <?php if ($canCancel): ?>
            <div class="rmp-card p-4 mb-4">
                <h2 class="section-title mb-2">Batalkan Pengajuan</h2>
                <form method="post" action="/student/loans/<?= $id ?>/cancel">
                    <?= $view->csrfField() ?>
                    <button type="submit" class="btn btn-soft-danger w-100"
                        data-confirm-message="Yakin membatalkan peminjaman ini?">Batalkan Peminjaman</button>
                </form>
            </div>
        <?php endif; ?>
        <?php if ($canExtend): ?>
            <div class="rmp-card p-4 mb-4">
                <h2 class="section-title mb-2">Ajukan Perpanjangan</h2>
                <form method="post" action="/student/loans/<?= $id ?>/extend">
                    <?= $view->csrfField() ?>
                    <textarea class="form-control mb-2" name="reason" rows="2" placeholder="Alasan perpanjangan" required></textarea>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'reason']) ?>
                    <button type="submit" class="btn btn-forest w-100">Kirim Permintaan</button>
                </form>
            </div>
        <?php endif; ?>
        <?= $view->partial('student/loan-extensions-card', ['extensions' => $extensions]) ?>
    </div>
</div>
