<?php
$avail = (int) ($book['available_stock'] ?? 0);
$coverUrl = !empty($book['cover_path'])
    ? '/media/books/' . (int) $book['id'] . '/cover'
    : '/assets/images/default-cover.svg';
?>
<article class="rmp-card p-3 h-100 d-flex flex-column">
    <a href="/student/catalog/<?= (int) $book['id'] ?>" class="d-block mb-3">
        <img
            src="<?= $view->e($coverUrl) ?>"
            alt="<?= $view->e('Sampul ' . ($book['title'] ?? '')) ?>"
            class="book-card-cover"
            loading="lazy"
        >
    </a>
    <div class="small text-muted mb-1"><?= $view->e($book['category_name'] ?? '') ?></div>
    <h2 class="fs-6 fw-bold mb-1">
        <a href="/student/catalog/<?= (int) $book['id'] ?>" class="text-dark">
            <?= $view->e($book['title'] ?? '') ?>
        </a>
    </h2>
    <div class="small text-muted mb-3"><?= $view->e($book['author'] ?? '') ?></div>
    <div class="mt-auto d-flex justify-content-between align-items-center gap-2">
        <?php if ($avail > 0): ?>
            <span class="badge-status badge-status-success">Tersedia: <?= $avail ?></span>
        <?php else: ?>
            <span class="badge-status badge-status-danger">Stok Habis</span>
        <?php endif; ?>
        <a href="/student/catalog/<?= (int) $book['id'] ?>" class="btn btn-outline-forest btn-sm">Detail</a>
    </div>
</article>
