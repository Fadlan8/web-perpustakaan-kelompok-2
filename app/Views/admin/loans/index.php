<?php

use App\Helpers\DateTimeHelper;
use App\Models\LoanQuery;

$tabs = [
    '' => 'Semua', 'pending' => 'Menunggu', 'approved' => 'Disetujui',
    'borrowed' => 'Dipinjam', 'overdue' => 'Terlambat', 'returned' => 'Dikembalikan',
    'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', 'expired' => 'Kedaluwarsa',
];
?>
<?= $view->partial('components/page-header', [
    'title' => 'Peminjaman',
    'subtitle' => 'Kelola pengajuan, reservasi pengambilan, dan status peminjaman',
]) ?>
<div class="rmp-card p-4">
    <div class="d-flex flex-wrap gap-2 mb-3">
        <?php foreach ($tabs as $key => $label): ?>
            <?php $href = '/admin/loans' . ($key !== '' ? '?status=' . $key : ''); ?>
            <a href="<?= $view->e($href) ?>" class="filter-pill <?= ($filters['status'] === $key) ? 'active' : '' ?>">
                <?= $view->e($label) ?>
            </a>
        <?php endforeach; ?>
    </div>
    <form method="get" action="/admin/loans" class="row g-2 mb-4">
        <input type="hidden" name="status" value="<?= $view->e($filters['status']) ?>">
        <div class="col-md-10">
            <input type="search" class="form-control" name="q" value="<?= $view->e($filters['q']) ?>"
                placeholder="Cari kode transaksi, judul buku, NIM, atau nama peminjam...">
        </div>
        <div class="col-md-2 d-grid"><button type="submit" class="btn btn-outline-forest">Cari</button></div>
    </form>
    <?php if ($items === []): ?>
        <?= $view->partial('components/empty-state', ['title' => 'Tidak ada data peminjaman', 'icon' => 'arrow-left-right']) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table rmp-table align-middle mb-0">
                <thead>
                    <tr><th>Kode</th><th>Buku</th><th>Peminjam</th><th>Diajukan</th><th>Batas / Jatuh Tempo</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $row): ?>
                        <?php $eff = LoanQuery::effectiveStatus($row, $nowUtc); ?>
                        <tr>
                            <td class="fw-semibold"><?= $view->e($row['loan_code']) ?></td>
                            <td><?= $view->e($row['book_title']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= $view->e($row['member_name']) ?></div>
                                <div class="small text-muted"><?= $view->e($row['nim']) ?></div>
                            </td>
                            <td><?= $view->e(DateTimeHelper::toWib($row['requested_at'])) ?></td>
                            <td>
                                <?php if ($eff === 'approved'): ?>
                                    <?= $view->e('Ambil: ' . DateTimeHelper::toWib($row['pickup_deadline'])) ?>
                                <?php else: ?>
                                    <?= $view->e(DateTimeHelper::toWib($row['due_at'])) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= $view->partial('components/status-badge', ['status' => $eff]) ?></td>
                            <td><a href="/admin/loans/<?= (int) $row['id'] ?>" class="btn btn-outline-forest btn-sm">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $view->partial('components/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'totalItems' => $totalItems,
            'baseUrl' => '/admin/loans', 'query' => $filters,
        ]) ?>
    <?php endif; ?>
</div>
