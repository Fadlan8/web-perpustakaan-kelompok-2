<?= $view->partial('components/page-header', [
    'title' => 'Buku',
    'subtitle' => $totalItems . ' judul terdaftar',
    'actionUrl' => '/admin/books/create',
    'actionLabel' => '+ Tambah Buku',
]) ?>
<div class="rmp-card p-4">
    <form method="get" action="/admin/books" class="row g-2 mb-4">
        <div class="col-md-5">
            <input type="search" class="form-control" name="q" value="<?= $view->e($filters['q']) ?>" placeholder="Cari judul atau penulis...">
        </div>
        <div class="col-md-3">
            <select name="category_id" class="form-select" aria-label="Filter kategori">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= ((int) $filters['category_id'] === (int) $cat['id']) ? 'selected' : '' ?>>
                        <?= $view->e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select" aria-label="Filter status">
                <option value="">Semua status</option>
                <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
                <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-outline-forest">Filter</button>
        </div>
    </form>
    <?php if ($items === []): ?>
        <?= $view->partial('components/empty-state', [
            'title' => 'Belum ada data buku',
            'icon' => 'book-open',
            'ctaUrl' => '/admin/books/create',
            'ctaLabel' => 'Tambah Buku',
        ]) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table rmp-table align-middle mb-0">
                <thead>
                    <tr><th>Sampul</th><th>Kode</th><th>Judul & Penulis</th><th>Kategori</th><th>Tahun</th><th>Stok</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $book): ?>
                        <?php $coverUrl = !empty($book['cover_path']) ? '/media/books/' . (int) $book['id'] . '/cover' : '/assets/images/default-cover.svg'; ?>
                        <tr>
                            <td><img src="<?= $view->e($coverUrl) ?>" alt="Sampul" class="book-thumb"></td>
                            <td class="small fw-semibold"><?= $view->e($book['book_code']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= $view->e($book['title']) ?></div>
                                <div class="small text-muted"><?= $view->e($book['author']) ?></div>
                            </td>
                            <td><?= $view->e($book['category_name']) ?></td>
                            <td><?= (int) $book['publication_year'] ?></td>
                            <td><?= (int) $book['available_stock'] ?> / <?= (int) $book['total_stock'] ?></td>
                            <td><?= $view->partial('components/status-badge', ['status' => (int) $book['is_active'] === 1 ? 'active' : 'inactive']) ?></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="/admin/books/<?= (int) $book['id'] ?>/edit" class="btn btn-outline-forest btn-sm">Ubah</a>
                                    <form method="post" action="/admin/books/<?= (int) $book['id'] ?>/status" class="m-0">
                                        <?= $view->csrfField() ?>
                                        <button type="submit" class="btn btn-outline-forest btn-sm">
                                            <?= (int) $book['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                    <form method="post" action="/admin/books/<?= (int) $book['id'] ?>/delete" class="m-0">
                                        <?= $view->csrfField() ?>
                                        <button
                                            type="submit"
                                            class="btn btn-soft-danger btn-sm"
                                            data-confirm-message="Hapus buku ini secara permanen?"
                                        >Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $view->partial('components/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'totalItems' => $totalItems,
            'baseUrl' => '/admin/books', 'query' => $filters,
        ]) ?>
    <?php endif; ?>
</div>
