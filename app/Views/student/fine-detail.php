<?php

use App\Helpers\DateTimeHelper;
use App\Helpers\FormatHelper;

?>
<?= $view->partial('components/breadcrumb', ['items' => [
    ['label' => 'Denda Saya', 'url' => '/student/fines'],
    ['label' => 'Tagihan #' . (int) $fine['id']],
]]) ?>
<?= $view->partial('components/page-header', [
    'title' => 'Detail Tagihan Denda',
    'subtitle' => 'Transaksi ' . $fine['loan_code'] . ' · ' . $fine['book_title'],
]) ?>
<div class="rmp-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="fs-4 fw-bold text-forest"><?= $view->e(FormatHelper::rupiah((int) $fine['amount'])) ?></span>
        <?= $view->partial('components/status-badge', ['status' => $fine['status']]) ?>
    </div>
    <dl class="row mb-0">
        <dt class="col-sm-4 text-muted">Jenis Denda</dt><dd class="col-sm-8"><?= $view->e(ucfirst($fine['type'])) ?></dd>
        <dt class="col-sm-4 text-muted">Keterangan</dt><dd class="col-sm-8"><?= $view->e($fine['notes'] ?? '-') ?></dd>
        <dt class="col-sm-4 text-muted">Tanggal Tagihan</dt><dd class="col-sm-8"><?= $view->e(DateTimeHelper::toWib($fine['created_at'])) ?></dd>
        <?php if ($fine['status'] === 'paid'): ?>
            <dt class="col-sm-4 text-muted">Dibayar Pada</dt><dd class="col-sm-8"><?= $view->e(DateTimeHelper::toWib($fine['paid_at'])) ?></dd>
            <dt class="col-sm-4 text-muted">Diterima Oleh</dt><dd class="col-sm-8"><?= $view->e($fine['receiver_name'] ?? '-') ?></dd>
        <?php else: ?>
            <dt class="col-sm-4 text-muted">Pembayaran</dt>
            <dd class="col-sm-8 text-muted">Silakan lunasi secara tunai di meja petugas perpustakaan.</dd>
        <?php endif; ?>
    </dl>
</div>
