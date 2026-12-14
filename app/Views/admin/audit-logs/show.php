<?php

use App\Helpers\DateTimeHelper;

?>
<?= $view->partial('components/breadcrumb', ['items' => [
    ['label' => 'Audit Log', 'url' => '/admin/audit-logs'],
    ['label' => 'Entri #' . (int) $entry['id']],
]]) ?>
<?= $view->partial('components/page-header', [
    'title' => 'Detail Audit #' . (int) $entry['id'],
    'subtitle' => $entry['action'],
]) ?>
<div class="rmp-card p-4">
    <dl class="row mb-4">
        <dt class="col-sm-3 text-muted">Waktu (WIB)</dt><dd class="col-sm-9"><?= $view->e(DateTimeHelper::toWib($entry['created_at'])) ?></dd>
        <dt class="col-sm-3 text-muted">Aktor</dt>
        <dd class="col-sm-9">
            <?= $view->e($entry['actor_username']
                ? $entry['actor_name'] . ' (@' . $entry['actor_username'] . ')' : 'Sistem/Anonim') ?>
        </dd>
        <dt class="col-sm-3 text-muted">Aksi</dt><dd class="col-sm-9 fw-semibold"><?= $view->e($entry['action']) ?></dd>
        <dt class="col-sm-3 text-muted">Entitas</dt>
        <dd class="col-sm-9"><?= $view->e(($entry['entity_type'] ?? '-') . ' #' . ($entry['entity_id'] ?? '-')) ?></dd>
    </dl>
    <div class="row g-3">
        <div class="col-md-6">
            <h2 class="fs-6 fw-bold">Nilai Sebelum</h2>
            <pre class="bg-cream p-3 rounded border small mb-0"><?= $view->e($entry['old_values'] ?? '-') ?></pre>
        </div>
        <div class="col-md-6">
            <h2 class="fs-6 fw-bold">Nilai Sesudah</h2>
            <pre class="bg-cream p-3 rounded border small mb-0"><?= $view->e($entry['new_values'] ?? '-') ?></pre>
        </div>
    </div>
</div>
