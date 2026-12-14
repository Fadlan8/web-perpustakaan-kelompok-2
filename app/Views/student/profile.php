<?= $view->partial('components/page-header', [
    'title' => 'Profil Mahasiswa',
    'subtitle' => 'NIM ' . $member['nim'] . ' · ' . $member['program_name'],
]) ?>
<div class="d-flex flex-wrap gap-2 mb-4 d-lg-none">
    <a href="/student/requests" class="btn btn-outline-forest btn-sm">Pengajuan</a>
    <a href="/student/history" class="btn btn-outline-forest btn-sm">Riwayat</a>
    <a href="/student/notifications" class="btn btn-outline-forest btn-sm">Notifikasi</a>
</div>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="rmp-card p-4">
            <h2 class="section-title mb-3">Data Diri</h2>
            <form method="post" action="/student/profile/update" novalidate>
                <?= $view->csrfField() ?>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">NIM</label>
                        <input type="text" class="form-control" value="<?= $view->e($member['nim']) ?>" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Program Studi</label>
                        <input type="text" class="form-control" value="<?= $view->e($member['program_name']) ?>" disabled>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="profName" class="form-label fw-semibold">Nama Lengkap</label>
                    <input type="text" class="form-control" id="profName" name="full_name"
                        value="<?= $view->e($old['full_name'] ?? $member['full_name']) ?>" required>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'full_name']) ?>
                </div>
                <div class="mb-3">
                    <label for="profPhone" class="form-label fw-semibold">Nomor Telepon</label>
                    <input type="text" class="form-control" id="profPhone" name="phone"
                        value="<?= $view->e($old['phone'] ?? $member['phone']) ?>" required>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'phone']) ?>
                </div>
                <div class="mb-3">
                    <label for="profAddress" class="form-label fw-semibold">Alamat</label>
                    <textarea
                        class="form-control" id="profAddress" name="address" rows="2" required
                    ><?= $view->e($old['address'] ?? $member['address']) ?></textarea>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'address']) ?>
                </div>
                <button type="submit" class="btn btn-forest">Simpan Profil</button>
            </form>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="rmp-card p-4">
            <h2 class="section-title mb-3">Ubah Kata Sandi</h2>
            <form method="post" action="/student/profile/password" novalidate>
                <?= $view->csrfField() ?>
                <div class="mb-3">
                    <label for="spCur" class="form-label fw-semibold">Kata Sandi Saat Ini</label>
                    <input type="password" class="form-control" id="spCur" name="current_password" required>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'current_password']) ?>
                </div>
                <div class="mb-3">
                    <label for="spNew" class="form-label fw-semibold">Kata Sandi Baru</label>
                    <input type="password" class="form-control" id="spNew" name="new_password" required>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'new_password']) ?>
                </div>
                <div class="mb-3">
                    <label for="spConf" class="form-label fw-semibold">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" class="form-control" id="spConf" name="password_confirmation" required>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'password_confirmation']) ?>
                </div>
                <button type="submit" class="btn btn-outline-forest w-100">Perbarui Kata Sandi</button>
            </form>
        </div>
    </div>
</div>
