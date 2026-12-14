<?php

use App\Helpers\DateTimeHelper;

?>
<?= $view->partial('components/page-header', [
    'title' => 'Perpanjangan Peminjaman',
    'subtitle' => 'Tinjau pengajuan perpanjangan jatuh tempo mahasiswa',
]) ?>
<div class="rmp-card p-4">
    <div class="d-flex gap-2 mb-4">
        <a href="/admin/extensions?tab=pending" class="filter-pill <?= $tab === 'pending' ? 'active' : '' ?>">Menunggu</a>
        <a href="/admin/extensions?tab=reviewed" class="filter-pill <?= $tab === 'reviewed' ? 'active' : '' ?>">Sudah Ditinjau</a>
    </div>
    <?php if ($items === []): ?>
        <?= $view->partial('components/empty-state', ['title' => 'Tidak ada pengajuan perpanjangan', 'icon' => 'clock']) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table rmp-table align-middle mb-0">
                <thead>
                    <tr><th>Pinjaman</th><th>Peminjam</th><th>Jatuh Tempo Awal</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $row): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= $view->e($row['loan_code']) ?></div>
                                <div class="small text-muted"><?= $view->e($row['book_title']) ?></div>
                            </td>
                            <td><?= $view->e($row['member_name'] . ' (' . $row['nim'] . ')') ?></td>
                            <td><?= $view->e(DateTimeHelper::toWib($row['previous_due_at'])) ?></td>
                            <td class="small"><?= $view->e($row['reason']) ?></td>
                            <td><?= $view->partial('components/status-badge', ['status' => $row['status']]) ?></td>
                            <td>
                                <?php if ($row['status'] === 'pending'): ?>
                                    <div class="d-flex flex-column gap-1">
                                        <form method="post" action="/admin/extensions/<?= (int) $row['id'] ?>/approve" class="m-0">
                                            <?= $view->csrfField() ?>
                                            <button type="submit" class="btn btn-forest btn-sm w-100">Setujui</button>
                                        </form>
                                        <form method="post" action="/admin/extensions/<?= (int) $row['id'] ?>/reject" class="d-flex gap-1 m-0">
                                            <?= $view->csrfField() ?>
                                            <input type="text" name="rejection_reason" class="form-control form-control-sm" placeholder="Alasan tolak" required>
                                            <button type="submit" class="btn btn-soft-danger btn-sm">Tolak</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="small text-muted">
                                        <?= $row['new_due_at']
                                            ? $view->e('Baru: ' . DateTimeHelper::toWib($row['new_due_at']))
                                            : $view->e($row['rejection_reason'] ?? '-') ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $view->partial('components/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'totalItems' => $totalItems,
            'baseUrl' => '/admin/extensions', 'query' => ['tab' => $tab],
        ]) ?>
    <?php endif; ?>
</div>
