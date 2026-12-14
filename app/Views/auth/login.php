<div class="text-center mb-3">
    <h1 class="font-serif fs-2 fw-bold text-forest mb-1">Selamat datang</h1>
    <p class="text-muted small mb-0">Masuk dengan akun Anda untuk mengakses RUANGMP.</p>
</div>
<div class="auth-switch mb-4" role="tablist" aria-label="Pilih mode autentikasi">
    <a href="/login" class="auth-switch-link active" aria-current="page">Masuk</a>
    <a href="/register" class="auth-switch-link">Daftar</a>
</div>
<?php if (!empty($errors['credentials'])): ?>
    <div class="alert alert-danger py-2 small" role="alert">
        <?= $view->e($errors['credentials']) ?>
    </div>
<?php endif; ?>
<form method="post" action="/login" novalidate>
    <?= $view->csrfField() ?>
    <div class="mb-3">
        <label for="loginUsername" class="form-label fw-semibold">Username</label>
        <input
            type="text"
            class="form-control"
            id="loginUsername"
            name="username"
            value="<?= $view->e($old['username'] ?? '') ?>"
            autocomplete="username"
            required
            placeholder="Masukkan username"
        >
    </div>
    <div class="mb-4">
        <label for="loginPassword" class="form-label fw-semibold">Kata Sandi</label>
        <div class="input-group">
            <input
                type="password"
                class="form-control"
                id="loginPassword"
                name="password"
                autocomplete="current-password"
                required
                placeholder="Masukkan kata sandi"
            >
            <button
                type="button"
                class="btn btn-outline-forest"
                data-toggle-password="loginPassword"
                aria-label="Tampilkan atau sembunyikan kata sandi"
                aria-pressed="false"
            >
                <i data-lucide="eye" class="icon-sm"></i>
            </button>
        </div>
    </div>
    <button type="submit" class="btn btn-forest w-100">Masuk</button>
</form>
<p class="text-center text-muted small mt-3 mb-0">
    Peran akun (Admin/Mahasiswa) dikenali otomatis dari sistem.
</p>
