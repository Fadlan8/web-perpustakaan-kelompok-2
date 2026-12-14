<?= $view->partial('components/page-header', [
    'title' => 'Profil Admin',
    'subtitle' => '@' . $user['username'],
]) ?>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="rmp-card p-4">
            <h2 class="section-title mb-3">Informasi Akun</h2>
            <form method="post" action="/admin/profile/update" novalidate>
                <?= $view->csrfField() ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Username</label>
                    <input type="text" class="form-control" value="<?= $view->e($user['username']) ?>" disabled>
                </div>
                <div class="mb-3">
                    <label for="admName" class="form-label fw-semibold">Nama Tampilan</label>
                    <input type="text" class="form-control" id="admName" name="display_name"
                        value="<?= $view->e($old['display_name'] ?? $user['display_name']) ?>" required>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'display_name']) ?>
                </div>
                <button type="submit" class="btn btn-forest">Simpan Profil</button>
            </form>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="rmp-card p-4">
            <h2 class="section-title mb-3">Ubah Kata Sandi</h2>
            <form method="post" action="/admin/profile/password" novalidate>
                <?= $view->csrfField() ?>
                <div class="mb-3">
                    <label for="apCur" class="form-label fw-semibold">Kata Sandi Saat Ini</label>
                    <input type="password" class="form-control" id="apCur" name="current_password" required>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'current_password']) ?>
                </div>
                <div class="mb-3">
                    <label for="apNew" class="form-label fw-semibold">Kata Sandi Baru</label>
                    <input type="password" class="form-control" id="apNew" name="new_password" required>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'new_password']) ?>
                </div>
                <div class="mb-3">
                    <label for="apConf" class="form-label fw-semibold">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" class="form-control" id="apConf" name="password_confirmation" required>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'password_confirmation']) ?>
                </div>
                <button type="submit" class="btn btn-outline-forest w-100">Perbarui Kata Sandi</button>
            </form>
        </div>
    </div>
</div>
