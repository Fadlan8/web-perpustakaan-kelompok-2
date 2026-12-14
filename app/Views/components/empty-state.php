<div class="text-center py-5 px-3">
    <div class="mb-2 text-muted empty-state-icon">
        <i data-lucide="<?= $view->e($icon ?? 'inbox') ?>"></i>
    </div>
    <h3 class="fs-5 fw-bold mb-1"><?= $view->e($title ?? 'Belum ada data') ?></h3>
    <p class="text-muted mb-3"><?= $view->e($description ?? 'Data akan tampil di sini setelah tersedia.') ?></p>
    <?php if (!empty($ctaUrl) && !empty($ctaLabel)): ?>
        <a href="<?= $view->e($ctaUrl) ?>" class="btn btn-forest"><?= $view->e($ctaLabel) ?></a>
    <?php endif; ?>
</div>
