<?php

use App\Helpers\DateTimeHelper;
use App\Models\LoanQuery;

?>
<?= $view->partial('components/page-header', [
    'title' => 'Pinjaman & Reservasi Aktif',
    'subtitle' => 'Buku yang sedang dipinjam atau siap diambil di perpustakaan',
]) ?>
<div class="rmp-card p-4">
    <?php if ($items === []): ?>
        <?= $view->partial('components/empty-state', [
            'title' => 'Tidak ada pinjaman aktif',
            'icon' => 'book-open',
            'ctaUrl' => '/student/catalog',
            'ctaLabel' => 'Cari Buku di Katalog',
        ]) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table rmp-table align-middle mb-0">
                <thead>
                    <tr><th>Kode</th><th>Judul Buku</th><th>Batas Ambil / Dipinjam</th><th>Jatuh Tempo</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $row): ?>
                        <?php $eff = LoanQuery::effectiveStatus($row, $nowUtc); ?>
                        <tr>
                            <td class="fw-semibold"><?= $view->e($row['loan_code']) ?></td>
                            <td><?= $view->e($row['book_title']) ?></td>
                            <td>
                                <?= $eff === 'approved'
                                    ? $view->e('Ambil s.d. ' . DateTimeHelper::toWib($row['pickup_deadline']))
                                    : $view->e(DateTimeHelper::toWib($row['borrowed_at'])) ?>
                            </td>
                            <td><?= $view->e(DateTimeHelper::toWib($row['due_at'])) ?></td>
                            <td><?= $view->partial('components/status-badge', ['status' => $eff]) ?></td>
                            <td><a href="/student/loans/<?= (int) $row['id'] ?>" class="btn btn-outline-forest btn-sm">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $view->partial('components/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'totalItems' => $totalItems,
            'baseUrl' => '/student/loans',
        ]) ?>
    <?php endif; ?>
</div>
