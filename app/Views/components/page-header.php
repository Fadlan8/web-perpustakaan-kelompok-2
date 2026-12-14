<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="page-title mb-1"><?= $view->e($title ?? '') ?></h1>
        <?php if (!empty($subtitle)): ?>
            <p class="text-muted mb-0"><?= $view->e($subtitle) ?></p>
        <?php endif; ?>
    </div>
    <?php if (!empty($actionUrl) && !empty($actionLabel)): ?>
        <a href="<?= $view->e($actionUrl) ?>" class="btn btn-forest no-print">
            <?= $view->e($actionLabel) ?>
        </a>
    <?php endif; ?>
</div>
