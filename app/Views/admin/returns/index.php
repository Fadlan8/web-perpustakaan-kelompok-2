<?php

use App\Helpers\DateTimeHelper;
use App\Helpers\FormatHelper;
use App\Models\LoanQuery;

?>
<?= $view->partial('components/page-header', [
    'title' => 'Pengembalian Buku',
    'subtitle' => 'Daftar buku yang sedang dipinjam dan menunggu pengembalian',
]) ?>
<div class="rmp-card p-4">
    <form method="get" action="/admin/returns" class="row g-2 mb-4">
        <div class="col-md-10">
            <input type="search" class="form-control" name="q" value="<?= $view->e($q ?? '') ?>"
                placeholder="Cari kode transaksi, judul buku, NIM, atau nama peminjam...">
        </div>
        <div class="col-md-2 d-grid"><button type="submit" class="btn btn-outline-forest">Cari</button></div>
    </form>
    <?php if ($items === []): ?>
        <?= $view->partial('components/empty-state', ['title' => 'Tidak ada buku menunggu pengembalian', 'icon' => 'rotate-ccw']) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table rmp-table align-middle mb-0">
                <thead>
                    <tr><th>Kode</th><th>Buku</th><th>Peminjam</th><th>Jatuh Tempo</th><th>Estimasi Denda</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $row): ?>
                        <?php $eff = LoanQuery::effectiveStatus($row, $nowUtc); ?>
                        <tr>
                            <td class="fw-semibold"><?= $view->e($row['loan_code']) ?></td>
                            <td><?= $view->e($row['book_title']) ?></td>
                            <td><?= $view->e($row['member_name'] . ' (' . $row['nim'] . ')') ?></td>
                            <td><?= $view->e(DateTimeHelper::toWib($row['due_at'])) ?></td>
                            <td><?= $view->e(FormatHelper::rupiah((int) ($row['estimate']['amount'] ?? 0))) ?></td>
                            <td><?= $view->partial('components/status-badge', ['status' => $eff]) ?></td>
                            <td><a href="/admin/returns/<?= (int) $row['id'] ?>" class="btn btn-forest btn-sm">Proses Kembali</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $view->partial('components/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'totalItems' => $totalItems,
            'baseUrl' => '/admin/returns', 'query' => ['q' => $q ?? ''],
        ]) ?>
    <?php endif; ?>
</div>
