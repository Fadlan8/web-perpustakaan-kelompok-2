<?php

use App\Helpers\DateTimeHelper;

?>
<?= $view->partial('components/page-header', [
    'title' => 'Riwayat Peminjaman',
    'subtitle' => 'Transaksi peminjaman yang telah selesai atau ditutup',
]) ?>
<div class="rmp-card p-4">
    <?php if ($items === []): ?>
        <?= $view->partial('components/empty-state', ['title' => 'Belum ada riwayat transaksi', 'icon' => 'history']) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table rmp-table align-middle mb-0">
                <thead>
                    <tr><th>Kode</th><th>Judul Buku</th><th>Diajukan</th><th>Ditutup</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= $view->e($row['loan_code']) ?></td>
                            <td><?= $view->e($row['book_title']) ?></td>
                            <td><?= $view->e(DateTimeHelper::toWib($row['requested_at'])) ?></td>
                            <td><?= $view->e(DateTimeHelper::toWib($row['closed_at'])) ?></td>
                            <td><?= $view->partial('components/status-badge', ['status' => $row['status']]) ?></td>
                            <td><a href="/student/loans/<?= (int) $row['id'] ?>" class="btn btn-outline-forest btn-sm">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $view->partial('components/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'totalItems' => $totalItems,
            'baseUrl' => '/student/history',
        ]) ?>
    <?php endif; ?>
</div>
