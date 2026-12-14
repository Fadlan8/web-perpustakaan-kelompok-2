<?php

use App\Helpers\DateTimeHelper;
use App\Helpers\FormatHelper;

?>
<?= $view->partial('components/page-header', [
    'title' => 'Denda Saya',
    'subtitle' => 'Total denda belum lunas: ' . FormatHelper::rupiah((int) $unpaidTotal),
]) ?>
<?php if ($overdueLoans !== []): ?>
    <div class="rmp-card p-4 mb-4">
        <h2 class="section-title mb-2">Estimasi Keterlambatan Pinjaman Aktif</h2>
        <p class="small text-muted mb-3">Estimasi ini belum menjadi tagihan tetap dan hanya dapat dilunasi setelah buku dikembalikan ke petugas.</p>
        <?php foreach ($overdueLoans as $ol): ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center border-top pt-2 mt-2 small">
                <div>
                    <strong><?= $view->e($ol['book_title']) ?></strong>
                    (Jatuh tempo: <?= $view->e(DateTimeHelper::toWib($ol['due_at'])) ?>)
                </div>
                <div class="text-danger fw-bold">
                    <?= (int) $ol['estimate']['late_days'] ?> hari · <?= $view->e(FormatHelper::rupiah((int) $ol['estimate']['amount'])) ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<div class="rmp-card p-4">
    <h2 class="section-title mb-3">Tagihan Denda Final</h2>
    <?php if ($items === []): ?>
        <?= $view->partial('components/empty-state', ['title' => 'Tidak ada tagihan denda', 'icon' => 'check-circle']) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table rmp-table align-middle mb-0">
                <thead>
                    <tr><th>Kode Pinjaman</th><th>Buku</th><th>Jenis</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $f): ?>
                        <tr>
                            <td class="fw-semibold"><?= $view->e($f['loan_code']) ?></td>
                            <td><?= $view->e($f['book_title']) ?></td>
                            <td><?= $view->e(ucfirst($f['type'])) ?></td>
                            <td class="fw-semibold"><?= $view->e(FormatHelper::rupiah((int) $f['amount'])) ?></td>
                            <td><?= $view->partial('components/status-badge', ['status' => $f['status']]) ?></td>
                            <td><a href="/student/fines/<?= (int) $f['id'] ?>" class="btn btn-outline-forest btn-sm">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $view->partial('components/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'totalItems' => $totalItems,
            'baseUrl' => '/student/fines',
        ]) ?>
    <?php endif; ?>
</div>
