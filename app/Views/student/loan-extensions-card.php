<?php

use App\Helpers\DateTimeHelper;

?>
<?php if ($extensions !== []): ?>
    <div class="rmp-card p-4">
        <h2 class="section-title mb-3">Riwayat Perpanjangan</h2>
        <?php foreach ($extensions as $ext): ?>
            <div class="border-bottom pb-2 mb-2 small">
                <div class="d-flex justify-content-between">
                    <?= $view->partial('components/status-badge', ['status' => $ext['status']]) ?>
                    <span class="text-muted"><?= $view->e(DateTimeHelper::toWibDate($ext['created_at'])) ?></span>
                </div>
                <div class="mt-1"><?= $view->e($ext['reason']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
