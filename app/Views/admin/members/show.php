<?php

use App\Helpers\DateTimeHelper;

$status = (string) $member['user_status'];
$id = (int) $member['id'];
?>
<?= $view->partial('components/breadcrumb', ['items' => [
    ['label' => 'Anggota', 'url' => '/admin/members'],
    ['label' => $member['full_name']],
]]) ?>
<?= $view->partial('components/page-header', [
    'title' => $member['full_name'],
    'subtitle' => 'NIM ' . $member['nim'] . ' · ' . $member['program_name'],
    'actionUrl' => '/admin/members/' . $id . '/edit',
    'actionLabel' => 'Ubah Data',
]) ?>
<?php if (!empty($tempPassword)): ?>
    <div class="alert alert-warning border mb-4" role="alert">
        <div class="fw-bold mb-1">Kata Sandi Sementara (Tampil Satu Kali)</div>
        <p class="mb-1 small">Sampaikan kata sandi ini secara privat kepada mahasiswa. Berlaku 24 jam.</p>
        <code class="fs-5 fw-bold text-dark"><?= $view->e($tempPassword) ?></code>
    </div>
<?php endif; ?>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="rmp-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="section-title mb-0">Profil Anggota</h2>
                <?= $view->partial('components/status-badge', ['status' => $status]) ?>
            </div>
            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted">Username</dt>
                <dd class="col-sm-8">@<?= $view->e($member['username']) ?></dd>
                <dt class="col-sm-4 text-muted">NIM</dt>
                <dd class="col-sm-8"><?= $view->e($member['nim']) ?></dd>
                <dt class="col-sm-4 text-muted">Program Studi</dt>
                <dd class="col-sm-8"><?= $view->e($member['program_code'] . ' — ' . $member['program_name']) ?></dd>
                <dt class="col-sm-4 text-muted">No. HP</dt>
                <dd class="col-sm-8"><?= $view->e($member['phone']) ?></dd>
                <dt class="col-sm-4 text-muted">Alamat</dt>
                <dd class="col-sm-8"><?= $view->e($member['address']) ?></dd>
                <dt class="col-sm-4 text-muted">Login Terakhir</dt>
                <dd class="col-sm-8"><?= $view->e(DateTimeHelper::toWib($member['last_login_at'])) ?></dd>
                <?php if (!empty($member['rejection_reason'])): ?>
                    <dt class="col-sm-4 text-muted">Alasan Penolakan</dt>
                    <dd class="col-sm-8 text-danger"><?= $view->e($member['rejection_reason']) ?></dd>
                <?php endif; ?>
            </dl>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="rmp-card p-4 d-flex flex-column gap-3">
            <h2 class="section-title mb-0">Verifikasi & Keamanan</h2>
            <?php if (in_array($status, ['pending', 'rejected'], true)): ?>
                <form method="post" action="/admin/members/<?= $id ?>/approve" class="m-0">
                    <?= $view->csrfField() ?>
                    <button type="submit" class="btn btn-forest w-100">Setujui & Aktifkan Akun</button>
                </form>
            <?php endif; ?>
            <?php if ($status === 'pending'): ?>
                <form method="post" action="/admin/members/<?= $id ?>/reject" class="border-top pt-3">
                    <?= $view->csrfField() ?>
                    <label for="rejReason" class="form-label fw-semibold small">Tolak Pendaftaran</label>
                    <input type="text" class="form-control mb-2" id="rejReason" name="rejection_reason" placeholder="Alasan wajib diisi" required>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'rejection_reason']) ?>
                    <button type="submit" class="btn btn-soft-danger w-100">Tolak Pendaftaran</button>
                </form>
            <?php endif; ?>
            <?php if (in_array($status, ['active', 'inactive'], true)): ?>
                <form method="post" action="/admin/members/<?= $id ?>/status" class="m-0">
                    <?= $view->csrfField() ?>
                    <button type="submit" class="btn btn-outline-forest w-100">
                        <?= $status === 'active' ? 'Nonaktifkan Anggota' : 'Aktifkan Kembali' ?>
                    </button>
                </form>
            <?php endif; ?>
            <form method="post" action="/admin/members/<?= $id ?>/reset-password" class="m-0">
                <?= $view->csrfField() ?>
                <button type="submit" class="btn btn-outline-forest w-100"
                    data-confirm-message="Buat kata sandi sementara baru untuk anggota ini?">Reset Kata Sandi Sementara</button>
            </form>
            <form method="post" action="/admin/members/<?= $id ?>/delete" class="m-0 border-top pt-3">
                <?= $view->csrfField() ?>
                <button type="submit" class="btn btn-soft-danger w-100"
                    data-confirm-message="Hapus permanen anggota ini jika belum memiliki transaksi?">Hapus Anggota</button>
            </form>
        </div>
    </div>
</div>
