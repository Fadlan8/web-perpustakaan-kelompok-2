<?php

use App\Helpers\DateTimeHelper;

?>
<?= $view->partial('components/page-header', [
    'title' => 'Audit Log',
    'subtitle' => 'Catatan aktivitas aplikasi (hanya baca, retensi 90 hari)',
]) ?>
<?php if (!empty($purgeBlocker)): ?>
    <div class="alert alert-warning border mb-4" role="alert">
        <strong>Perhatian Pemeliharaan:</strong> <?= $view->e($purgeBlocker) ?>
    </div>
<?php endif; ?>
<div class="rmp-card p-4">
    <form method="get" action="/admin/audit-logs" class="row g-2 align-items-end mb-4">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Aktor</label>
            <input type="search" class="form-control" name="actor" value="<?= $view->e($filters['actor']) ?>" placeholder="Username / nama">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Aksi</label>
            <input type="search" class="form-control" name="action" value="<?= $view->e($filters['action']) ?>" placeholder="Contoh: loan.approved">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Dari (WIB)</label>
            <input type="date" class="form-control" name="start" value="<?= $view->e($filters['start']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Sampai (WIB)</label>
            <input type="date" class="form-control" name="end" value="<?= $view->e($filters['end']) ?>">
        </div>
        <div class="col-md-2 d-grid"><button type="submit" class="btn btn-outline-forest">Filter</button></div>
    </form>
    <?php if ($items === []): ?>
        <?= $view->partial('components/empty-state', ['title' => 'Tidak ada catatan audit pada filter ini', 'icon' => 'shield-check']) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table rmp-table align-middle mb-0">
                <thead><tr><th>Waktu (WIB)</th><th>Aktor</th><th>Aksi</th><th>Entitas</th><th>ID</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($items as $row): ?>
                        <tr>
                            <td class="small"><?= $view->e(DateTimeHelper::toWib($row['created_at'])) ?></td>
                            <td><?= $view->e($row['actor_username'] ? '@' . $row['actor_username'] : 'Sistem/Anonim') ?></td>
                            <td class="fw-semibold small"><?= $view->e($row['action']) ?></td>
                            <td class="small"><?= $view->e($row['entity_type'] ?? '-') ?></td>
                            <td class="small"><?= $row['entity_id'] !== null ? (int) $row['entity_id'] : '-' ?></td>
                            <td><a href="/admin/audit-logs/<?= (int) $row['id'] ?>" class="btn btn-outline-forest btn-sm">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $view->partial('components/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'totalItems' => $totalItems,
            'baseUrl' => '/admin/audit-logs', 'query' => $filters,
        ]) ?>
    <?php endif; ?>
</div>
