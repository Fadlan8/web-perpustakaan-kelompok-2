<?php
$isEdit = $member !== null;
$val = static function (string $k, string $def = '') use ($old, $member): string {
    return (string) ($old[$k] ?? ($member[$k] ?? $def));
};
?>
<?= $view->partial('components/breadcrumb', ['items' => [
    ['label' => 'Anggota', 'url' => '/admin/members'],
    ['label' => $isEdit ? 'Ubah Anggota' : 'Tambah Anggota'],
]]) ?>
<?= $view->partial('components/page-header', ['title' => $isEdit ? 'Ubah Data Anggota' : 'Tambah Anggota Mahasiswa']) ?>
<div class="rmp-card p-4">
    <form method="post" action="<?= $view->e($actionUrl) ?>" novalidate>
        <?= $view->csrfField() ?>
        <div class="row g-3">
            <div class="col-md-4">
                <label for="mNim" class="form-label fw-semibold">NIM</label>
                <input type="text" class="form-control" id="mNim" name="nim" value="<?= $view->e($val('nim')) ?>" required>
                <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'nim']) ?>
            </div>
            <div class="col-md-8">
                <label for="mName" class="form-label fw-semibold">Nama Lengkap</label>
                <input type="text" class="form-control" id="mName" name="full_name" value="<?= $view->e($val('full_name')) ?>" required>
                <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'full_name']) ?>
            </div>
            <div class="col-md-6">
                <label for="mProgram" class="form-label fw-semibold">Program Studi</label>
                <select class="form-select" id="mProgram" name="study_program_id" required>
                    <option value="">Pilih program studi</option>
                    <?php foreach ($programs as $prog): ?>
                        <option value="<?= (int) $prog['id'] ?>" <?= $val('study_program_id') === (string) $prog['id'] ? 'selected' : '' ?>>
                            <?= $view->e($prog['code'] . ' — ' . $prog['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'study_program_id']) ?>
            </div>
            <div class="col-md-6">
                <label for="mPhone" class="form-label fw-semibold">No. HP</label>
                <input type="text" class="form-control" id="mPhone" name="phone" value="<?= $view->e($val('phone')) ?>" required>
                <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'phone']) ?>
            </div>
            <?php if (!$isEdit): ?>
                <div class="col-md-6">
                    <label for="mUsername" class="form-label fw-semibold">Username</label>
                    <input type="text" class="form-control" id="mUsername" name="username" value="<?= $view->e($val('username')) ?>" required>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'username']) ?>
                </div>
            <?php endif; ?>
            <div class="col-12">
                <label for="mAddress" class="form-label fw-semibold">Alamat</label>
                <textarea class="form-control" id="mAddress" name="address" rows="2" required><?= $view->e($val('address')) ?></textarea>
                <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'address']) ?>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="/admin/members" class="btn btn-outline-forest">Batal</a>
            <button type="submit" class="btn btn-forest">Simpan Anggota</button>
        </div>
    </form>
</div>
