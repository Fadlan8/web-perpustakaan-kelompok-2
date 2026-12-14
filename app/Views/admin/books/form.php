<?php
$isEdit = $book !== null;
$val = static function (string $k, string $def = '') use ($old, $book): string {
    return (string) ($old[$k] ?? ($book[$k] ?? $def));
};
$coverUrl = ($isEdit && !empty($book['cover_path']))
    ? '/media/books/' . (int) $book['id'] . '/cover'
    : '/assets/images/default-cover.svg';
?>
<?= $view->partial('components/breadcrumb', ['items' => [
    ['label' => 'Buku', 'url' => '/admin/books'],
    ['label' => $isEdit ? 'Ubah Buku' : 'Tambah Buku'],
]]) ?>
<?= $view->partial('components/page-header', ['title' => $isEdit ? 'Ubah Data Buku' : 'Tambah Buku Baru']) ?>
<div class="rmp-card p-4">
    <form method="post" action="<?= $view->e($actionUrl) ?>" enctype="multipart/form-data" novalidate>
        <?= $view->csrfField() ?>
        <div class="row g-4">
            <div class="col-md-3 text-center">
                <img src="<?= $view->e($coverUrl) ?>" alt="Pratinjau sampul" class="cover-preview mb-3" data-cover-preview="1">
                <div>
                    <label for="bookCover" class="form-label fw-semibold small d-block">Sampul (JPG/PNG maks 5 MB)</label>
                    <input type="file" class="form-control form-control-sm" id="bookCover" name="cover" accept="image/jpeg,image/png" data-cover-input="1">
                    <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'cover']) ?>
                </div>
            </div>
            <div class="col-md-9">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="bookTitle" class="form-label fw-semibold">Judul Buku</label>
                        <input type="text" class="form-control" id="bookTitle" name="title" value="<?= $view->e($val('title')) ?>" required>
                        <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'title']) ?>
                    </div>
                    <div class="col-md-4">
                        <label for="bookCat" class="form-label fw-semibold">Kategori</label>
                        <select class="form-select" id="bookCat" name="category_id" required>
                            <option value="">Pilih kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= $val('category_id') === (string) $cat['id'] ? 'selected' : '' ?>>
                                    <?= $view->e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'category_id']) ?>
                    </div>
                    <div class="col-md-6">
                        <label for="bookAuthor" class="form-label fw-semibold">Penulis</label>
                        <input type="text" class="form-control" id="bookAuthor" name="author" value="<?= $view->e($val('author')) ?>" required>
                        <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'author']) ?>
                    </div>
                    <div class="col-md-6">
                        <label for="bookPublisher" class="form-label fw-semibold">Penerbit (opsional)</label>
                        <input type="text" class="form-control" id="bookPublisher" name="publisher" value="<?= $view->e($val('publisher')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="bookIsbn" class="form-label fw-semibold">ISBN (opsional)</label>
                        <input type="text" class="form-control" id="bookIsbn" name="isbn" value="<?= $view->e($val('isbn')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="bookYear" class="form-label fw-semibold">Tahun Terbit</label>
                        <input
                            type="number" class="form-control" id="bookYear" name="publication_year"
                            value="<?= $view->e($val('publication_year', date('Y'))) ?>" required
                        >
                        <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'publication_year']) ?>
                    </div>
                    <div class="col-md-4">
                        <label for="bookStock" class="form-label fw-semibold">Total Stok</label>
                        <input
                            type="number" class="form-control" id="bookStock" name="total_stock"
                            min="0" value="<?= $view->e($val('total_stock', '1')) ?>" required
                        >
                        <?= $view->partial('components/form-error', ['errors' => $errors, 'field' => 'total_stock']) ?>
                    </div>
                    <div class="col-12">
                        <label for="bookDesc" class="form-label fw-semibold">Deskripsi (opsional)</label>
                        <textarea class="form-control" id="bookDesc" name="description" rows="3"><?= $view->e($val('description')) ?></textarea>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="/admin/books" class="btn btn-outline-forest">Batal</a>
                    <button type="submit" class="btn btn-forest">Simpan Buku</button>
                </div>
            </div>
        </div>
    </form>
</div>
