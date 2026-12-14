<div class="text-center mb-3">
    <h1 class="font-serif fs-2 fw-bold text-forest mb-1">Buat akun mahasiswa</h1>
    <p class="text-muted small mb-0">Pendaftaran akan diverifikasi oleh petugas perpustakaan.</p>
</div>
<div class="auth-switch mb-4" role="tablist" aria-label="Pilih mode autentikasi">
    <a href="/login" class="auth-switch-link">Masuk</a>
    <a href="/register" class="auth-switch-link active" aria-current="page">Daftar</a>
</div>
<form method="post" action="/register" novalidate>
    <?= $view->csrfField() ?>
    <div class="mb-3">
        <label for="regNim" class="form-label fw-semibold">NIM</label>
        <input type="text" class="form-control" id="regNim" name="nim" value="<?= $view->e($old['nim'] ?? '') ?>" required>
        <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'nim']) ?>
    </div>
    <div class="mb-3">
        <label for="regName" class="form-label fw-semibold">Nama Lengkap</label>
        <input type="text" class="form-control" id="regName" name="full_name" value="<?= $view->e($old['full_name'] ?? '') ?>" required>
        <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'full_name']) ?>
    </div>
    <div class="mb-3">
        <label for="regProgram" class="form-label fw-semibold">Program Studi</label>
        <select class="form-select" id="regProgram" name="study_program_id" required>
            <option value="">Pilih program studi</option>
            <?php foreach ($programs as $prog): ?>
                <option value="<?= (int) $prog['id'] ?>" <?= ((string) ($old['study_program_id'] ?? '') === (string) $prog['id']) ? 'selected' : '' ?>>
                    <?= $view->e($prog['code'] . ' — ' . $prog['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'study_program_id']) ?>
    </div>
    <div class="mb-3">
        <label for="regAddress" class="form-label fw-semibold">Alamat</label>
        <textarea
            class="form-control"
            id="regAddress"
            name="address"
            rows="2"
            required
        ><?= $view->e($old['address'] ?? '') ?></textarea>
        <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'address']) ?>
    </div>
    <div class="mb-3">
        <label for="regPhone" class="form-label fw-semibold">Nomor Telepon</label>
        <input type="text" class="form-control" id="regPhone" name="phone" value="<?= $view->e($old['phone'] ?? '') ?>" required>
        <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'phone']) ?>
    </div>
    <div class="mb-3">
        <label for="regUsername" class="form-label fw-semibold">Username</label>
        <input
            type="text"
            class="form-control"
            id="regUsername"
            name="username"
            value="<?= $view->e($old['username'] ?? '') ?>"
            autocomplete="username"
            required
        >
        <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'username']) ?>
    </div>
    <div class="mb-3">
        <label for="regPassword" class="form-label fw-semibold">Kata Sandi (min. 8 karakter)</label>
        <input
            type="password"
            class="form-control"
            id="regPassword"
            name="password"
            autocomplete="new-password"
            required
        >
        <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'password']) ?>
    </div>
    <div class="mb-4">
        <label for="regConfirm" class="form-label fw-semibold">Konfirmasi Kata Sandi</label>
        <input
            type="password"
            class="form-control"
            id="regConfirm"
            name="password_confirmation"
            autocomplete="new-password"
            required
        >
        <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'password_confirmation']) ?>
    </div>
    <button type="submit" class="btn btn-forest w-100">Daftar Akun</button>
</form>
