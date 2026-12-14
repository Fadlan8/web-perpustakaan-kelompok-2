<?php

use App\Helpers\DateTimeHelper;
use App\Helpers\FormatHelper;
use App\Models\LoanQuery;

?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="/admin/reports?<?= $view->e(http_build_query($filters)) ?>" class="btn btn-outline-forest">Kembali</a>
    <button type="button" class="btn btn-forest" data-print-btn="1">Cetak Halaman</button>
</div>
<div class="rmp-card p-4">
    <div class="border-bottom pb-3 mb-3">
        <h1 class="font-serif fs-3 fw-bold text-forest mb-1">Laporan Peminjaman RUANGMP</h1>
        <div class="small text-muted">
            Periode pengajuan: <?= $view->e($filters['start']) ?> s.d. <?= $view->e($filters['end']) ?> WIB
            · Dicetak: <?= $view->e($generatedAt) ?> · Total: <?= count($items) ?> data
        </div>
    </div>
    <?php if ($items === []): ?>
        <p class="text-muted mb-0">Tidak ada data transaksi pada filter yang dipilih.</p>
    <?php else: ?>
        <table class="table table-bordered rmp-table align-middle mb-0">
            <thead>
                <tr><th>Kode</th><th>NIM</th><th>Nama</th><th>Judul Buku</th><th>Diajukan</th><th>Status</th><th>Denda</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $r): ?>
                    <?php $eff = LoanQuery::effectiveStatus($r, $nowUtc); ?>
                    <tr>
                        <td><?= $view->e($r['loan_code']) ?></td>
                        <td><?= $view->e($r['nim']) ?></td>
                        <td><?= $view->e($r['member_name']) ?></td>
                        <td><?= $view->e($r['book_title']) ?></td>
                        <td><?= $view->e(DateTimeHelper::toWibDate($r['requested_at'])) ?></td>
                        <td><?= $view->e(FormatHelper::statusLabel($eff)) ?></td>
                        <td><?= $view->e(FormatHelper::rupiah((int) $r['fine_total'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
