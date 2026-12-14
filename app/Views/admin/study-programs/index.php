<?= $view->partial('components/page-header', [
    'title' => 'Program Studi',
    'subtitle' => count($items) . ' program studi terdaftar',
]) ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="rmp-card p-4">
            <h2 class="section-title mb-3">Tambah Program Studi</h2>
            <form method="post" action="/admin/study-programs/create" novalidate>
                <?= $view->csrfField() ?>
                <div class="mb-3">
                    <label for="spCode" class="form-label fw-semibold">Kode Prodi</label>
                    <input
                        type="text" class="form-control" id="spCode" name="code"
                        value="<?= $view->e($old['code'] ?? '') ?>" placeholder="Contoh: TI" required
                    >
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'code']) ?>
                </div>
                <div class="mb-3">
                    <label for="spName" class="form-label fw-semibold">Nama Program Studi</label>
                    <input type="text" class="form-control" id="spName" name="name" value="<?= $view->e($old['name'] ?? '') ?>" required>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'name']) ?>
                </div>
                <button type="submit" class="btn btn-forest w-100">Simpan Prodi</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="rmp-card p-4">
            <form method="get" action="/admin/study-programs" class="row g-2 mb-3">
                <div class="col">
                    <input type="search" class="form-control" name="q" value="<?= $view->e($q ?? '') ?>" placeholder="Cari kode atau nama...">
                </div>
                <div class="col-auto"><button type="submit" class="btn btn-outline-forest">Cari</button></div>
            </form>
            <?php if ($items === []): ?>
                <?= $view->partial('components/empty-state', ['title' => 'Belum ada program studi', 'icon' => 'graduation-cap']) ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table rmp-table align-middle mb-0">
                        <thead><tr><th>Kode</th><th>Nama</th><th>Anggota</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php foreach ($items as $row): ?>
                                <?php $spStatus = (int) $row['is_active'] === 1 ? 'active' : 'inactive'; ?>
                                <tr>
                                    <td class="fw-semibold"><?= $view->e($row['code']) ?></td>
                                    <td><?= $view->e($row['name']) ?></td>
                                    <td><?= (int) $row['member_count'] ?></td>
                                    <td><?= $view->partial('components/status-badge', ['status' => $spStatus]) ?></td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            <button type="button" class="btn btn-outline-forest btn-sm"
                                                data-bs-toggle="modal" data-bs-target="#editProgramModal"
                                                data-edit-trigger="1" data-edit-target="editProgramModal"
                                                data-action="/admin/study-programs/<?= (int) $row['id'] ?>/update"
                                                data-code="<?= $view->e($row['code']) ?>"
                                                data-name="<?= $view->e($row['name']) ?>">Ubah</button>
                                            <form method="post" action="/admin/study-programs/<?= (int) $row['id'] ?>/status" class="m-0">
                                                <?= $view->csrfField() ?>
                                                <button type="submit" class="btn btn-outline-forest btn-sm">
                                                    <?= (int) $row['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                </button>
                                            </form>
                                            <form method="post" action="/admin/study-programs/<?= (int) $row['id'] ?>/delete" class="m-0">
                                                <?= $view->csrfField() ?>
                                                <button type="submit" class="btn btn-soft-danger btn-sm"
                                                    data-confirm-message="Hapus program studi ini?">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $view->partial('admin/study-programs/edit-modal') ?>
