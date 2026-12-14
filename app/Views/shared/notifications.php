<?php

use App\Helpers\DateTimeHelper;

?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="page-title mb-1">Notifikasi</h1>
        <p class="text-muted mb-0">Pembaruan status transaksi, verifikasi, dan pengingat jatuh tempo</p>
    </div>
    <?php if ($items !== []): ?>
        <form method="post" action="<?= $view->e($readPostUrl) ?>" class="m-0">
            <?= $view->csrfField() ?>
            <input type="hidden" name="all" value="1">
            <button type="submit" class="btn btn-outline-forest btn-sm">Tandai Semua Dibaca</button>
        </form>
    <?php endif; ?>
</div>
<div class="rmp-card p-3 p-md-4">
    <?php if ($items === []): ?>
        <?= $view->partial('components/empty-state', ['title' => 'Belum ada notifikasi', 'icon' => 'bell']) ?>
    <?php else: ?>
        <div class="list-group list-group-flush">
            <?php foreach ($items as $n): ?>
                <?php $isUnread = empty($n['read_at']); ?>
                <div class="list-group-item px-3 py-3 <?= $isUnread ? 'notif-unread' : '' ?>">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-bold"><?= $view->e($n['title']) ?></div>
                            <p class="mb-1 small"><?= $view->e($n['message']) ?></p>
                            <div class="small text-muted"><?= $view->e(DateTimeHelper::toWib($n['created_at'])) ?></div>
                        </div>
                        <div class="d-flex gap-2">
                            <?php if (!empty($n['action_path']) && str_starts_with((string) $n['action_path'], '/')): ?>
                                <a href="<?= $view->e($n['action_path']) ?>" class="btn btn-outline-forest btn-sm">Buka</a>
                            <?php endif; ?>
                            <?php if ($isUnread): ?>
                                <form method="post" action="<?= $view->e($readPostUrl) ?>" class="m-0">
                                    <?= $view->csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
                                    <button type="submit" class="btn btn-forest btn-sm">Dibaca</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?= $view->partial('components/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'totalItems' => $totalItems, 'baseUrl' => $baseUrl,
        ]) ?>
    <?php endif; ?>
</div>
