<?php if (!empty($flashes)): ?>
    <div class="flash-container" aria-live="polite" aria-atomic="false">
        <?php foreach ($flashes as $flash): ?>
            <?php
            $type = (string) ($flash['type'] ?? 'info');
            $cls = match ($type) {
                'success' => 'alert-success',
                'error', 'danger' => 'alert-danger',
                'warning' => 'alert-warning',
                default => 'alert-info',
            };
            ?>
            <div class="alert <?= $cls ?> alert-dismissible fade show border" role="alert">
                <span>
                    <?= $view->e($flash['message'] ?? '') ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
