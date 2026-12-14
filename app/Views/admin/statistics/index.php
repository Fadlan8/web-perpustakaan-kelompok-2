<?php

use App\Helpers\FormatHelper;

$catLabels = array_map(static fn (array $r): string => (string) $r['name'], $stats['by_category']);
$catValues = array_map(static fn (array $r): int => (int) $r['total'], $stats['by_category']);
?>
<?= $view->partial('components/page-header', ['title' => 'Statistik', 'subtitle' => 'Ringkasan koleksi dan peminjaman periode WIB']) ?>
<div class="rmp-card p-3 p-md-4 mb-4">
    <form method="get" action="/admin/statistics" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label for="stStart" class="form-label fw-semibold small">Tanggal Mulai</label>
            <input type="date" class="form-control" id="stStart" name="start" value="<?= $view->e($start) ?>">
        </div>
        <div class="col-md-4">
            <label for="stEnd" class="form-label fw-semibold small">Tanggal Akhir</label>
            <input type="date" class="form-control" id="stEnd" name="end" value="<?= $view->e($end) ?>">
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-forest flex-grow-1">Terapkan Periode</button>
            <a href="/admin/reports?start=<?= $view->e($start) ?>&end=<?= $view->e($end) ?>" class="btn btn-outline-forest">Buka Laporan</a>
        </div>
    </form>
</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <?= $view->partial('components/statistic-card', [
            'value' => (int) $stats['total_transactions'], 'label' => 'Total pengajuan periode', 'icon' => 'file-text',
        ]) ?>
    </div>
    <div class="col-6 col-lg-3">
        <?= $view->partial('components/statistic-card', [
            'value' => $stats['on_time_ratio'] !== null ? $stats['on_time_ratio'] . '%' : '–',
            'label' => 'Dikembalikan tepat waktu', 'icon' => 'check-circle',
        ]) ?>
    </div>
    <div class="col-6 col-lg-3">
        <?= $view->partial('components/statistic-card', [
            'value' => FormatHelper::rupiah((int) $stats['paid_fines']), 'label' => 'Denda terkumpul', 'icon' => 'banknote',
        ]) ?>
    </div>
    <div class="col-6 col-lg-3">
        <?= $view->partial('components/statistic-card', [
            'value' => FormatHelper::rupiah((int) $stats['unpaid_fines']), 'label' => 'Denda belum lunas', 'icon' => 'alert-circle',
        ]) ?>
    </div>
</div>
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="rmp-card p-4 h-100">
            <h2 class="section-title mb-3">Tren Pengambilan Buku</h2>
            <?php if (array_sum($stats['trend']['values']) === 0): ?>
                <?= $view->partial('components/empty-state', ['title' => 'Belum ada data pengambilan pada periode ini', 'icon' => 'trending-up']) ?>
            <?php else: ?>
                <div class="chart-container">
                    <canvas data-chart-type="line" data-chart-label="Pengambilan"
                        data-chart-labels="<?= $view->e(json_encode($stats['trend']['labels'])) ?>"
                        data-chart-values="<?= $view->e(json_encode($stats['trend']['values'])) ?>"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="rmp-card p-4 h-100">
            <h2 class="section-title mb-3">Peminjaman per Kategori</h2>
            <?php if ($catValues === []): ?>
                <?= $view->partial('components/empty-state', ['title' => 'Belum ada data kategori', 'icon' => 'pie-chart']) ?>
            <?php else: ?>
                <div class="chart-container">
                    <canvas data-chart-type="doughnut" data-chart-label="Kategori"
                        data-chart-labels="<?= $view->e(json_encode($catLabels)) ?>"
                        data-chart-values="<?= $view->e(json_encode($catValues)) ?>"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $view->partial('admin/statistics/rankings', ['stats' => $stats]) ?>
