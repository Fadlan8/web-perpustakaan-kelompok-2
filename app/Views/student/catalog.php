<?= $view->partial('components/page-header', [
    'title' => 'Katalog Buku',
    'subtitle' => $totalItems . ' judul tersedia di perpustakaan',
]) ?>
<div class="rmp-card p-3 p-md-4 mb-4">
    <form method="get" action="/student/catalog" class="row g-2">
        <div class="col-md-6">
            <input
                type="search"
                class="form-control"
                name="q"
                value="<?= $view->e($filters['q']) ?>"
                placeholder="Cari judul buku atau nama penulis..."
            >
        </div>
        <div class="col-md-4">
            <select name="category_id" class="form-select" aria-label="Filter kategori">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= ((int) $filters['category_id'] === (int) $cat['id']) ? 'selected' : '' ?>>
                        <?= $view->e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-forest flex-grow-1">Cari</button>
            <?php if ($filters['q'] !== '' || !empty($filters['category_id'])): ?>
                <a href="/student/catalog" class="btn btn-outline-forest">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>
<?php if ($items === []): ?>
    <div class="rmp-card p-4">
        <?= $view->partial('components/empty-state', [
            'title' => 'Buku tidak ditemukan',
            'description' => 'Coba ubah kata kunci pencarian atau pilih kategori lain.',
            'icon' => 'search',
            'ctaUrl' => '/student/catalog',
            'ctaLabel' => 'Reset Filter',
        ]) ?>
    </div>
<?php else: ?>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3">
        <?php foreach ($items as $book): ?>
            <div class="col"><?= $view->partial('components/book-card', ['book' => $book]) ?></div>
        <?php endforeach; ?>
    </div>
    <?= $view->partial('components/pagination', [
        'page' => $page, 'totalPages' => $totalPages, 'totalItems' => $totalItems,
        'baseUrl' => '/student/catalog', 'query' => $filters,
    ]) ?>
<?php endif; ?>
