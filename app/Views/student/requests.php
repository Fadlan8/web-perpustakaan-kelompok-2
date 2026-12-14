<?php

use App\Helpers\DateTimeHelper;
use App\Models\LoanQuery;

?>
<?= $view->partial('components/page-header', [
    'title' => 'Pengajuan Peminjaman',
    'subtitle' => 'Pantau status pengajuan dan batas pengambilan buku',
    'actionUrl' => '/student/catalog',
    'actionLabel' => 'Jelajahi Katalog',
]) ?>
<div class="rmp-card p-4">
    <?php if ($items === []): ?>
        <?= $view->partial('components/empty-state', [
            'title' => 'Belum ada pengajuan',
            'icon' => 'inbox',
            'ctaUrl' => '/student/catalog',
            'ctaLabel' => 'Cari Buku di Katalog',
        ]) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table rmp-table align-middle mb-0">
                <thead>
                    <tr><th>Kode</th><th>Judul Buku</th><th>Diajukan</th><th>Batas Ambil</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $row): ?>
                        <?php $eff = LoanQuery::effectiveStatus($row, $nowUtc); ?>
                        <tr>
                            <td class="fw-semibold"><?= $view->e($row['loan_code']) ?></td>
                            <td><?= $view->e($row['book_title']) ?></td>
                            <td><?= $view->e(DateTimeHelper::toWib($row['requested_at'])) ?></td>
                            <td><?= $view->e(DateTimeHelper::toWib($row['pickup_deadline'])) ?></td>
                            <td><?= $view->partial('components/status-badge', ['status' => $eff]) ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="/student/loans/<?= (int) $row['id'] ?>" class="btn btn-outline-forest btn-sm">Detail</a>
                                    <?php if (in_array($eff, ['pending', 'approved'], true)): ?>
                                        <form method="post" action="/student/loans/<?= (int) $row['id'] ?>/cancel" class="m-0">
                                            <?= $view->csrfField() ?>
                                            <button type="submit" class="btn btn-soft-danger btn-sm"
                                                data-confirm-message="Batalkan pengajuan peminjaman ini?">Batalkan</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $view->partial('components/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'totalItems' => $totalItems,
            'baseUrl' => '/student/requests',
        ]) ?>
    <?php endif; ?>
</div>
