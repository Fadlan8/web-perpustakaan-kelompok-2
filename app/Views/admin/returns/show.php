<?php

use App\Helpers\DateTimeHelper;
use App\Helpers\FormatHelper;

$id = (int) $loan['id'];
?>
<?= $view->partial('components/breadcrumb', ['items' => [
    ['label' => 'Pengembalian', 'url' => '/admin/returns'],
    ['label' => $loan['loan_code']],
]]) ?>
<?= $view->partial('components/page-header', [
    'title' => 'Konfirmasi Pengembalian',
    'subtitle' => $loan['loan_code'] . ' · ' . $loan['book_title'],
]) ?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="rmp-card p-4">
            <h2 class="section-title mb-3">Ringkasan Pinjaman</h2>
            <dl class="row mb-0">
                <dt class="col-sm-5 text-muted">Peminjam</dt>
                <dd class="col-sm-7"><?= $view->e($loan['member_name'] . ' (' . $loan['nim'] . ')') ?></dd>
                <dt class="col-sm-5 text-muted">Dipinjam</dt><dd class="col-sm-7"><?= $view->e(DateTimeHelper::toWib($loan['borrowed_at'])) ?></dd>
                <dt class="col-sm-5 text-muted">Jatuh Tempo</dt><dd class="col-sm-7"><?= $view->e(DateTimeHelper::toWib($loan['due_at'])) ?></dd>
                <dt class="col-sm-5 text-muted">Tarif Denda</dt>
                <dd class="col-sm-7"><?= $view->e(FormatHelper::rupiah((int) $loan['daily_fine_rate'])) ?>/hari</dd>
                <dt class="col-sm-5 text-muted">Estimasi Terlambat</dt><dd class="col-sm-7 fw-bold"><?= (int) $estimate['late_days'] ?> hari</dd>
                <dt class="col-sm-5 text-muted">Estimasi Denda</dt>
                <dd class="col-sm-7 fw-bold text-danger"><?= $view->e(FormatHelper::rupiah((int) $estimate['amount'])) ?></dd>
            </dl>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="rmp-card p-4">
            <h2 class="section-title mb-3">Pemeriksaan Kondisi Buku</h2>
            <form method="post" action="/admin/loans/<?= $id ?>/return" novalidate>
                <?= $view->csrfField() ?>
                <div class="mb-3">
                    <label for="retCond" class="form-label fw-semibold">Kondisi Buku</label>
                    <select class="form-select" id="retCond" name="book_condition" required>
                        <option value="good" <?= ($old['book_condition'] ?? '') === 'good' ? 'selected' : '' ?>>Baik</option>
                        <option value="damaged" <?= ($old['book_condition'] ?? '') === 'damaged' ? 'selected' : '' ?>>Rusak</option>
                        <option value="lost" <?= ($old['book_condition'] ?? '') === 'lost' ? 'selected' : '' ?>>Hilang</option>
                    </select>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'book_condition']) ?>
                </div>
                <div class="mb-3">
                    <label for="retCirc" class="form-label fw-semibold">Kelayakan Sirkulasi (untuk kondisi rusak)</label>
                    <select class="form-select" id="retCirc" name="is_circulatable">
                        <option value="1" <?= ($old['is_circulatable'] ?? '1') === '1' ? 'selected' : '' ?>>Masih dapat dipinjamkan kembali</option>
                        <option value="0" <?= ($old['is_circulatable'] ?? '') === '0' ? 'selected' : '' ?>>Tidak layak (kurangi total stok 1)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="retRep" class="form-label fw-semibold">Biaya Penggantian Kerusakan/Kehilangan (Rp)</label>
                    <input type="number" class="form-control" id="retRep" name="replacement_amount" min="0"
                        value="<?= $view->e($old['replacement_amount'] ?? '0') ?>">
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'replacement_amount']) ?>
                </div>
                <div class="mb-4">
                    <label for="retNotes" class="form-label fw-semibold">Catatan Kondisi (wajib jika rusak/hilang)</label>
                    <textarea class="form-control" id="retNotes" name="condition_notes" rows="3"><?= $view->e($old['condition_notes'] ?? '') ?></textarea>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'condition_notes']) ?>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <a href="/admin/returns" class="btn btn-outline-forest">Batal</a>
                    <button type="submit" class="btn btn-forest"
                        data-confirm-message="Konfirmasi pengembalian buku dan hitung denda final?">Konfirmasi Pengembalian</button>
                </div>
            </form>
        </div>
    </div>
</div>
