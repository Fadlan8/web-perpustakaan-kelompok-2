<?php

use App\Helpers\DateTimeHelper;
use App\Helpers\FormatHelper;

$activeCount = (int) $elig['active_count'];
$maxLoans = (int) $elig['max_active_loans'];
?>
<div class="rmp-card p-4 mb-4">
    <h1 class="page-title mb-1">Halo, <?= $view->e($member['full_name']) ?></h1>
    <p class="text-muted mb-0">
        NIM <?= $view->e($member['nim']) ?> · <?= $view->e($member['program_name']) ?>
    </p>
</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <?= $view->partial('components/statistic-card', [
            'value' => $activeCount . ' / ' . $maxLoans,
            'label' => 'Pinjaman & Reservasi Aktif',
            'icon' => 'book-open',
        ]) ?>
    </div>
    <div class="col-6 col-lg-3">
        <?= $view->partial('components/statistic-card', [
            'value' => $pendingCount,
            'label' => 'Pengajuan Menunggu',
            'icon' => 'clock',
        ]) ?>
    </div>
    <div class="col-6 col-lg-3">
        <?= $view->partial('components/statistic-card', [
            'value' => FormatHelper::rupiah((int) $unpaidTotal),
            'label' => 'Denda Belum Lunas',
            'icon' => 'banknote',
        ]) ?>
    </div>
    <div class="col-6 col-lg-3">
        <?= $view->partial('components/statistic-card', [
            'value' => $soonest !== null ? DateTimeHelper::toWibDate($soonest['due_at']) : '-',
            'label' => $soonest !== null ? 'Jatuh Tempo Terdekat' : 'Tidak Ada Jatuh Tempo',
            'icon' => 'calendar',
        ]) ?>
    </div>
</div>
<?php if (!$elig['eligible']): ?>
    <div class="alert alert-warning border mb-4" role="alert">
        <strong>Catatan Kelayakan Pinjaman:</strong>
        <?= $view->e(implode(' ', $elig['reasons'])) ?>
    </div>
<?php endif; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="section-title mb-0">Buku Terbaru</h2>
    <div class="d-flex gap-2">
        <a href="/student/catalog" class="btn btn-forest btn-sm">Jelajahi Katalog</a>
        <a href="/student/loans" class="btn btn-outline-forest btn-sm">Pinjaman Saya</a>
    </div>
</div>
<?php if ($latestBooks === []): ?>
    <div class="rmp-card p-4">
        <?= $view->partial('components/empty-state', ['title' => 'Belum ada buku tersedia', 'icon' => 'book-open']) ?>
    </div>
<?php else: ?>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3">
        <?php foreach ($latestBooks as $book): ?>
            <div class="col"><?= $view->partial('components/book-card', ['book' => $book]) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
