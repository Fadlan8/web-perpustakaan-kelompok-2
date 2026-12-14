<div class="mb-3">
    <h1 class="font-serif fs-3 fw-bold text-forest mb-1">Ubah Kata Sandi</h1>
    <p class="text-muted small mb-0">
        <?php if (!empty($forced)): ?>
            Anda menggunakan kata sandi sementara. Wajib buat kata sandi baru sebelum melanjutkan.
        <?php else: ?>
            Perbarui kata sandi akun Anda secara berkala.
        <?php endif; ?>
    </p>
</div>
<form method="post" action="/change-password" novalidate>
    <?= $view->csrfField() ?>
    <div class="mb-3">
        <label for="curPass" class="form-label fw-semibold">
            <?= !empty($forced) ? 'Kata Sandi Sementara' : 'Kata Sandi Saat Ini' ?>
        </label>
        <input type="password" class="form-control" id="curPass" name="current_password" required>
        <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'current_password']) ?>
    </div>
    <div class="mb-3">
        <label for="newPass" class="form-label fw-semibold">Kata Sandi Baru (min. 8 karakter)</label>
        <input type="password" class="form-control" id="newPass" name="new_password" required>
        <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'new_password']) ?>
    </div>
    <div class="mb-4">
        <label for="confPass" class="form-label fw-semibold">Konfirmasi Kata Sandi Baru</label>
        <input type="password" class="form-control" id="confPass" name="password_confirmation" required>
        <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'password_confirmation']) ?>
    </div>
    <button type="submit" class="btn btn-forest w-100">Simpan Kata Sandi</button>
</form>
<form method="post" action="/logout" class="mt-3">
    <?= $view->csrfField() ?>
    <button type="submit" class="btn btn-outline-forest w-100">Logout</button>
</form>
