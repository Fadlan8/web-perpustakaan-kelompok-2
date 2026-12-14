<?php
$val = static function (string $key) use ($old, $settings): string {
    return (string) ($old[$key] ?? ($settings[$key] ?? ''));
};
?>
<?= $view->partial('components/page-header', [
    'title' => 'Pengaturan Kebijakan',
    'subtitle' => 'Perubahan berlaku untuk persetujuan dan pengajuan baru tanpa mengubah transaksi yang sedang berjalan',
]) ?>
<div class="rmp-card p-4">
    <form method="post" action="/admin/settings/update" novalidate>
        <?= $view->csrfField() ?>
        <div class="row g-3">
            <div class="col-md-4">
                <label for="sMax" class="form-label fw-semibold">Maks. Pinjaman Aktif (1–20)</label>
                <input type="number" class="form-control" id="sMax" name="max_active_loans" min="1" max="20"
                    value="<?= $view->e($val('max_active_loans')) ?>" required>
                <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'max_active_loans']) ?>
            </div>
            <div class="col-md-4">
                <label for="sDur" class="form-label fw-semibold">Lama Pinjam Default (Hari, 1–365)</label>
                <input type="number" class="form-control" id="sDur" name="loan_duration_days" min="1" max="365"
                    value="<?= $view->e($val('loan_duration_days')) ?>" required>
                <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'loan_duration_days']) ?>
            </div>
            <div class="col-md-4">
                <label for="sPick" class="form-label fw-semibold">Batas Pengambilan (Jam, 1–168)</label>
                <input type="number" class="form-control" id="sPick" name="pickup_deadline_hours" min="1" max="168"
                    value="<?= $view->e($val('pickup_deadline_hours')) ?>" required>
                <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'pickup_deadline_hours']) ?>
            </div>
            <div class="col-md-4">
                <label for="sFine" class="form-label fw-semibold">Denda per 24 Jam Penuh (Rp)</label>
                <input type="number" class="form-control" id="sFine" name="daily_fine_amount" min="0" max="1000000"
                    value="<?= $view->e($val('daily_fine_amount')) ?>" required>
                <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'daily_fine_amount']) ?>
            </div>
            <div class="col-md-4">
                <label for="sExtMax" class="form-label fw-semibold">Maks. Perpanjangan (0–10)</label>
                <input type="number" class="form-control" id="sExtMax" name="max_loan_extensions" min="0" max="10"
                    value="<?= $view->e($val('max_loan_extensions')) ?>" required>
                <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'max_loan_extensions']) ?>
            </div>
            <div class="col-md-4">
                <label for="sExtDur" class="form-label fw-semibold">Durasi Perpanjangan (Hari, 1–365)</label>
                <input type="number" class="form-control" id="sExtDur" name="extension_duration_days" min="1" max="365"
                    value="<?= $view->e($val('extension_duration_days')) ?>" required>
                <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'extension_duration_days']) ?>
            </div>
            <div class="col-md-4">
                <label for="sBlock" class="form-label fw-semibold">Blokir Pinjaman Jika Ada Denda Unpaid</label>
                <select class="form-select" id="sBlock" name="block_unpaid_fines">
                    <option value="1" <?= $val('block_unpaid_fines') === '1' ? 'selected' : '' ?>>Ya, Blokir</option>
                    <option value="0" <?= $val('block_unpaid_fines') === '0' ? 'selected' : '' ?>>Tidak</option>
                </select>
            </div>
        </div>
        <div class="d-flex justify-content-end mt-4">
            <button type="submit" class="btn btn-forest"
                data-confirm-message="Simpan perubahan pengaturan kebijakan peminjaman?">Simpan Pengaturan</button>
        </div>
    </form>
</div>
