<?= $view->partial('components/page-header', [
    'title' => 'Kategori Buku',
    'subtitle' => count($items) . ' kategori terdaftar',
]) ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="rmp-card p-4">
            <h2 class="section-title mb-3">Tambah Kategori</h2>
            <form method="post" action="/admin/categories/create" novalidate>
                <?= $view->csrfField() ?>
                <div class="mb-3">
                    <label for="catName" class="form-label fw-semibold">Nama Kategori</label>
                    <input type="text" class="form-control" id="catName" name="name" value="<?= $view->e($old['name'] ?? '') ?>" required>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'name']) ?>
                </div>
                <div class="mb-3">
                    <label for="catDesc" class="form-label fw-semibold">Deskripsi (opsional)</label>
                    <textarea class="form-control" id="catDesc" name="description" rows="2"><?= $view->e($old['description'] ?? '') ?></textarea>
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'description']) ?>
                </div>
                <button type="submit" class="btn btn-forest w-100">Simpan Kategori</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="rmp-card p-4">
            <form method="get" action="/admin/categories" class="row g-2 mb-3">
                <div class="col">
                    <input type="search" class="form-control" name="q" value="<?= $view->e($q ?? '') ?>" placeholder="Cari nama kategori...">
                </div>
                <div class="col-auto"><button type="submit" class="btn btn-outline-forest">Cari</button></div>
            </form>
            <?php if ($items === []): ?>
                <?= $view->partial('components/empty-state', ['title' => 'Belum ada kategori', 'icon' => 'tags']) ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table rmp-table align-middle mb-0">
                        <thead><tr><th>Nama</th><th>Buku</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php foreach ($items as $row): ?>
                                <?php $catStatus = (int) $row['is_active'] === 1 ? 'active' : 'inactive'; ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= $view->e($row['name']) ?></div>
                                        <?php if (!empty($row['description'])): ?>
                                            <div class="small text-muted"><?= $view->e($row['description']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= (int) $row['book_count'] ?></td>
                                    <td><?= $view->partial('components/status-badge', ['status' => $catStatus]) ?></td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            <button type="button" class="btn btn-outline-forest btn-sm"
                                                data-bs-toggle="modal" data-bs-target="#editCategoryModal"
                                                data-edit-trigger="1" data-edit-target="editCategoryModal"
                                                data-action="/admin/categories/<?= (int) $row['id'] ?>/update"
                                                data-name="<?= $view->e($row['name']) ?>"
                                                data-description="<?= $view->e($row['description'] ?? '') ?>">Ubah</button>
                                            <form method="post" action="/admin/categories/<?= (int) $row['id'] ?>/status" class="m-0">
                                                <?= $view->csrfField() ?>
                                                <button type="submit" class="btn btn-outline-forest btn-sm">
                                                    <?= (int) $row['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                </button>
                                            </form>
                                            <form method="post" action="/admin/categories/<?= (int) $row['id'] ?>/delete" class="m-0">
                                                <?= $view->csrfField() ?>
                                                <button type="submit" class="btn btn-soft-danger btn-sm"
                                                    data-confirm-message="Hapus kategori ini?">Hapus</button>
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
<?= $view->partial('admin/categories/edit-modal') ?>
