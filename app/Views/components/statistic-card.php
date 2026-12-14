<div class="kpi-card">
    <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="kpi-value"><?= $view->e((string) ($value ?? '0')) ?></span>
        <?php if (!empty($icon)): ?>
            <span class="text-forest opacity-75"><i data-lucide="<?= $view->e($icon) ?>"></i></span>
        <?php endif; ?>
    </div>
    <div class="kpi-label"><?= $view->e($label ?? '') ?></div>
</div>
