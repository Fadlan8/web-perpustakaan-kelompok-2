<?php

use App\Helpers\FormatHelper;

?>
<?= $view->partial('components/page-header', [
    'title' => 'Denda',
    'subtitle' => 'Tarif keterlambatan aktif: ' . FormatHelper::rupiah((int) $policy['daily_fine_amount']) . ' / 24 jam penuh',
    'actionUrl' => '/admin/settings',
    'actionLabel' => 'Aturan Peminjaman',
]) ?>
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <?= $view->partial('components/statistic-card', [
            'value' => FormatHelper::rupiah((int) $metrics['total_unpaid']),
            'label' => 'Belum Dibayar',
            'icon' => 'alert-circle',
        ]) ?>
    </div>
    <div class="col-md-4">
        <?= $view->partial('components/statistic-card', [
            'value' => FormatHelper::rupiah((int) $metrics['total_paid']),
            'label' => 'Sudah Dibayar',
            'icon' => 'check-circle',
        ]) ?>
    </div>
    <div class="col-md-4">
        <?= $view->partial('components/statistic-card', [
            'value' => (int) $metrics['late_cases'],
            'label' => 'Kasus Keterlambatan',
            'icon' => 'clock',
        ]) ?>
    </div>
</div>
<div class="rmp-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex gap-2">
            <a href="/admin/fines?status=unpaid" class="filter-pill <?= $status === 'unpaid' ? 'active' : '' ?>">Belum Lunas</a>
            <a href="/admin/fines?status=paid" class="filter-pill <?= $status === 'paid' ? 'active' : '' ?>">Lunas</a>
            <a href="/admin/fines?status=all" class="filter-pill <?= $status === 'all' ? 'active' : '' ?>">Semua</a>
        </div>
        <form method="get" action="/admin/fines" class="d-flex gap-2">
            <input type="hidden" name="status" value="<?= $view->e($status) ?>">
            <input type="search" class="form-control form-control-sm" name="q" value="<?= $view->e($q ?? '') ?>" placeholder="Cari anggota/buku/kode...">
            <button type="submit" class="btn btn-outline-forest btn-sm">Cari</button>
        </form>
    </div>
    <?php if ($items === []): ?>
        <?= $view->partial('components/empty-state', ['title' => 'Tidak ada tagihan denda pada filter ini', 'icon' => 'banknote']) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table rmp-table align-middle mb-0">
                <thead>
                    <tr><th>Pinjaman</th><th>Peminjam</th><th>Buku</th><th>Jenis</th><th>Terlambat</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $f): ?>
                        <tr>
                            <td class="fw-semibold"><?= $view->e($f['loan_code']) ?></td>
                            <td><?= $view->e($f['member_name'] . ' (' . $f['nim'] . ')') ?></td>
                            <td><?= $view->e($f['book_title']) ?></td>
                            <td><?= $view->e(ucfirst($f['type'])) ?></td>
                            <td><?= $f['type'] === 'late' ? ((int) ($f['late_days'] ?? 0) . ' hari') : '-' ?></td>
                            <td class="fw-semibold"><?= $view->e(FormatHelper::rupiah((int) $f['amount'])) ?></td>
                            <td><?= $view->partial('components/status-badge', ['status' => $f['status']]) ?></td>
                            <td><a href="/admin/fines/<?= (int) $f['id'] ?>" class="btn btn-outline-forest btn-sm">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $view->partial('components/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'totalItems' => $totalItems,
            'baseUrl' => '/admin/fines', 'query' => ['status' => $status, 'q' => $q ?? ''],
        ]) ?>
    <?php endif; ?>
</div>
