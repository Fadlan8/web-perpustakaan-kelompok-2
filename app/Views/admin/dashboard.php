<?php

use App\Helpers\DateTimeHelper;
use App\Helpers\FormatHelper;
use App\Models\LoanQuery;

$hasChart = array_sum($chart['values']) > 0;
?>
<?= $view->partial('components/page-header', ['title' => 'Dashboard', 'subtitle' => 'Ringkasan perpustakaan']) ?>
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <?= $view->partial('components/statistic-card', ['value' => (int) $summary['total_titles'], 'label' => 'Judul buku aktif', 'icon' => 'book-open']) ?>
    </div>
    <div class="col-6 col-lg-3">
        <?= $view->partial('components/statistic-card', ['value' => (int) $summary['active_members'], 'label' => 'Anggota aktif', 'icon' => 'users']) ?>
    </div>
    <div class="col-6 col-lg-3">
        <?= $view->partial('components/statistic-card', [
            'value' => (int) $summary['borrowed_count'], 'label' => 'Sedang dipinjam', 'icon' => 'arrow-left-right',
        ]) ?>
    </div>
    <div class="col-6 col-lg-3">
        <?= $view->partial('components/statistic-card', [
            'value' => FormatHelper::rupiah((int) $summary['unpaid_fines']), 'label' => 'Denda belum lunas', 'icon' => 'banknote',
        ]) ?>
    </div>
</div>
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <a href="/admin/members?status=pending" class="rmp-card p-3 d-flex justify-content-between align-items-center">
            <span>Verifikasi Anggota Menunggu</span>
            <strong class="badge text-bg-warning"><?= (int) $summary['pending_members'] ?></strong>
        </a>
    </div>
    <div class="col-md-4">
        <a href="/admin/loans?status=pending" class="rmp-card p-3 d-flex justify-content-between align-items-center">
            <span>Pengajuan Pinjaman Menunggu</span>
            <strong class="badge text-bg-warning"><?= (int) $summary['pending_loans'] ?></strong>
        </a>
    </div>
    <div class="col-md-4">
        <a href="/admin/extensions?tab=pending" class="rmp-card p-3 d-flex justify-content-between align-items-center">
            <span>Perpanjangan Menunggu</span>
            <strong class="badge text-bg-warning"><?= (int) $summary['pending_extensions'] ?></strong>
        </a>
    </div>
</div>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="rmp-card p-4 h-100">
            <h2 class="section-title mb-1">Peminjaman per hari</h2>
            <p class="small text-muted mb-3">7 hari terakhir (pengambilan buku)</p>
            <?php if (!$hasChart): ?>
                <?= $view->partial('components/empty-state', ['title' => 'Belum ada pengambilan 7 hari terakhir', 'icon' => 'bar-chart-2']) ?>
            <?php else: ?>
                <div class="chart-container">
                    <canvas
                        data-chart-type="bar"
                        data-chart-label="Pengambilan"
                        data-chart-labels="<?= $view->e(json_encode($chart['labels'])) ?>"
                        data-chart-values="<?= $view->e(json_encode($chart['values'])) ?>"
                    ></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="rmp-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="section-title mb-0">Peminjaman terbaru</h2>
                <a href="/admin/loans" class="btn btn-outline-forest btn-sm">Lihat Semua</a>
            </div>
            <?php if ($recentLoans === []): ?>
                <?= $view->partial('components/empty-state', ['title' => 'Belum ada data peminjaman terbaru', 'icon' => 'inbox']) ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table rmp-table align-middle mb-0">
                        <thead><tr><th>Buku</th><th>Peminjam</th><th>Jatuh Tempo</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php foreach ($recentLoans as $rl): ?>
                                <?php $eff = LoanQuery::effectiveStatus($rl, $nowUtc); ?>
                                <tr>
                                    <td class="fw-semibold"><?= $view->e($rl['book_title']) ?></td>
                                    <td><?= $view->e($rl['member_name']) ?></td>
                                    <td class="small"><?= $view->e(DateTimeHelper::toWibDate($rl['due_at'])) ?></td>
                                    <td><?= $view->partial('components/status-badge', ['status' => $eff]) ?></td>
                                    <td><a href="/admin/loans/<?= (int) $rl['id'] ?>" class="btn btn-outline-forest btn-sm">Detail</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
