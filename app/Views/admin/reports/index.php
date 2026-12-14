<?php

use App\Helpers\DateTimeHelper;
use App\Helpers\FormatHelper;
use App\Models\LoanQuery;

$qs = http_build_query($filters);
?>
<?= $view->partial('components/page-header', [
    'title' => 'Laporan Peminjaman',
    'subtitle' => 'Filter berdasarkan tanggal pengajuan (WIB), kategori, dan status',
]) ?>
<div class="rmp-card p-4">
    <form method="get" action="/admin/reports" class="row g-2 align-items-end mb-4">
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Dari</label>
            <input type="date" name="start" class="form-control" value="<?= $view->e($filters['start']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Sampai</label>
            <input type="date" name="end" class="form-control" value="<?= $view->e($filters['end']) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Kategori</label>
            <select name="category_id" class="form-select">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= ((int) $filters['category_id'] === (int) $c['id']) ? 'selected' : '' ?>>
                        <?= $view->e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select">
                <option value="">Semua</option>
                <?php foreach (['pending', 'approved', 'borrowed', 'overdue', 'returned', 'rejected', 'cancelled', 'expired'] as $st): ?>
                    <option value="<?= $st ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>>
                        <?= $view->e(FormatHelper::statusLabel($st)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-forest flex-grow-1">Terapkan</button>
            <a href="/admin/reports/print?<?= $view->e($qs) ?>" class="btn btn-outline-forest">Cetak</a>
            <a href="/admin/reports/export?<?= $view->e($qs) ?>" class="btn btn-outline-forest">CSV</a>
        </div>
    </form>
    <?php if ($items === []): ?>
        <?= $view->partial('components/empty-state', ['title' => 'Tidak ada transaksi pada filter ini', 'icon' => 'file-text']) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table rmp-table align-middle mb-0">
                <thead><tr><th>Kode</th><th>Peminjam</th><th>Buku</th><th>Kategori</th><th>Diajukan</th><th>Status</th><th>Denda</th></tr></thead>
                <tbody>
                    <?php foreach ($items as $r): ?>
                        <?php $eff = LoanQuery::effectiveStatus($r, $nowUtc); ?>
                        <tr>
                            <td class="fw-semibold"><?= $view->e($r['loan_code']) ?></td>
                            <td><?= $view->e($r['member_name'] . ' (' . $r['nim'] . ')') ?></td>
                            <td><?= $view->e($r['book_title']) ?></td>
                            <td><?= $view->e($r['category_name']) ?></td>
                            <td class="small"><?= $view->e(DateTimeHelper::toWib($r['requested_at'])) ?></td>
                            <td><?= $view->partial('components/status-badge', ['status' => $eff]) ?></td>
                            <td><?= $view->e(FormatHelper::rupiah((int) $r['fine_total'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $view->partial('components/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'totalItems' => $totalItems,
            'baseUrl' => '/admin/reports', 'query' => $filters,
        ]) ?>
    <?php endif; ?>
</div>
