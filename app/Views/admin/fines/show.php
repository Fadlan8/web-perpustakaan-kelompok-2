<?php

use App\Helpers\DateTimeHelper;
use App\Helpers\FormatHelper;

$id = (int) $fine['id'];
?>
<?= $view->partial('components/breadcrumb', ['items' => [
    ['label' => 'Denda', 'url' => '/admin/fines'],
    ['label' => 'Tagihan #' . $id],
]]) ?>
<?= $view->partial('components/page-header', [
    'title' => 'Tagihan Denda #' . $id,
    'subtitle' => $fine['loan_code'] . ' · ' . $fine['member_name'] . ' (' . $fine['nim'] . ')',
]) ?>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="rmp-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="fs-3 fw-bold text-forest"><?= $view->e(FormatHelper::rupiah((int) $fine['amount'])) ?></span>
                <?= $view->partial('components/status-badge', ['status' => $fine['status']]) ?>
            </div>
            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted">Judul Buku</dt><dd class="col-sm-8"><?= $view->e($fine['book_title']) ?></dd>
                <dt class="col-sm-4 text-muted">Jenis Tagihan</dt><dd class="col-sm-8"><?= $view->e(ucfirst($fine['type'])) ?></dd>
                <dt class="col-sm-4 text-muted">Keterangan</dt><dd class="col-sm-8"><?= $view->e($fine['notes'] ?? '-') ?></dd>
                <dt class="col-sm-4 text-muted">Dibuat</dt><dd class="col-sm-8"><?= $view->e(DateTimeHelper::toWib($fine['created_at'])) ?></dd>
                <?php if ($fine['status'] === 'paid'): ?>
                    <dt class="col-sm-4 text-muted">Lunas Pada</dt><dd class="col-sm-8"><?= $view->e(DateTimeHelper::toWib($fine['paid_at'])) ?></dd>
                    <dt class="col-sm-4 text-muted">Diterima Oleh</dt><dd class="col-sm-8"><?= $view->e($fine['receiver_name'] ?? '-') ?></dd>
                <?php endif; ?>
            </dl>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="rmp-card p-4">
            <h2 class="section-title mb-2">Pelunasan Tunai</h2>
            <?php if ($fine['status'] === 'unpaid'): ?>
                <p class="small text-muted mb-3">
                    Pastikan Anda telah menerima uang tunai penuh sebesar
                    <strong><?= $view->e(FormatHelper::rupiah((int) $fine['amount'])) ?></strong>.
                </p>
                <form method="post" action="/admin/fines/<?= $id ?>/pay">
                    <?= $view->csrfField() ?>
                    <button type="submit" class="btn btn-forest w-100"
                        data-confirm-message="Konfirmasi pelunasan tunai penuh sebesar <?= $view->e(FormatHelper::rupiah((int) $fine['amount'])) ?>?">
                        Konfirmasi Lunas Tunai
                    </button>
                </form>
            <?php else: ?>
                <p class="text-success fw-semibold mb-0">Tagihan ini sudah dilunasi.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
