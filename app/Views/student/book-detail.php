<?php
$coverUrl = !empty($book['cover_path'])
    ? '/media/books/' . (int) $book['id'] . '/cover'
    : '/assets/images/default-cover.svg';
$canRequest = $available > 0 && $elig['eligible'] && !$hasOpen;
?>
<?= $view->partial('components/breadcrumb', ['items' => [
    ['label' => 'Katalog', 'url' => '/student/catalog'],
    ['label' => $book['title']],
]]) ?>
<div class="rmp-card p-4">
    <div class="row g-4">
        <div class="col-md-4 col-lg-3 text-center">
            <img src="<?= $view->e($coverUrl) ?>" alt="Sampul buku" class="book-detail-cover">
        </div>
        <div class="col-md-8 col-lg-9">
            <div class="small text-muted mb-1"><?= $view->e($book['category_name']) ?> · <?= $view->e($book['book_code']) ?></div>
            <h1 class="page-title mb-2"><?= $view->e($book['title']) ?></h1>
            <p class="fs-5 text-muted mb-3">Oleh <?= $view->e($book['author']) ?></p>
            <div class="d-flex flex-wrap gap-2 mb-4">
                <?php if ($available > 0): ?>
                    <span class="badge-status badge-status-success">Stok Tersedia: <?= (int) $available ?></span>
                <?php else: ?>
                    <span class="badge-status badge-status-danger">Stok Habis</span>
                <?php endif; ?>
                <span class="badge-status badge-status-muted">Tahun <?= (int) $book['publication_year'] ?></span>
                <?php if (!empty($book['publisher'])): ?>
                    <span class="badge-status badge-status-muted">Penerbit: <?= $view->e($book['publisher']) ?></span>
                <?php endif; ?>
                <?php if (!empty($book['isbn'])): ?>
                    <span class="badge-status badge-status-muted">ISBN: <?= $view->e($book['isbn']) ?></span>
                <?php endif; ?>
            </div>
            <?php if (!empty($book['description'])): ?>
                <p class="mb-4"><?= nl2br($view->e($book['description'])) ?></p>
            <?php endif; ?>
            <?php if ($canRequest): ?>
                <form method="post" action="/student/loans/request" class="m-0">
                    <?= $view->csrfField() ?>
                    <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">
                    <button type="submit" class="btn btn-forest">Ajukan Peminjaman (1 Eksemplar)</button>
                </form>
            <?php else: ?>
                <div class="alert alert-secondary border mb-0">
                    <?php if ($hasOpen): ?>
                        Anda sudah memiliki pengajuan atau pinjaman aktif untuk judul buku ini.
                    <?php elseif ($available <= 0): ?>
                        Stok buku saat ini sedang habis atau sudah direservasi seluruhnya.
                    <?php else: ?>
                        <?= $view->e(implode(' ', $elig['reasons'])) ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
