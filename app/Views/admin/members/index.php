<?= $view->partial('components/page-header', [
    'title' => 'Anggota',
    'subtitle' => $totalItems . ' anggota terdaftar',
    'actionUrl' => '/admin/members/create',
    'actionLabel' => '+ Tambah Anggota',
]) ?>
<div class="rmp-card p-4">
    <div class="d-flex flex-wrap gap-2 mb-3">
        <?php
        $tabs = ['' => 'Semua', 'pending' => 'Menunggu', 'active' => 'Aktif', 'rejected' => 'Ditolak', 'inactive' => 'Nonaktif'];
        foreach ($tabs as $key => $label):
            $active = ($status ?? '') === $key ? 'active' : '';
            $href = '/admin/members' . ($key !== '' ? '?status=' . $key : '');
        ?>
            <a href="<?= $view->e($href) ?>" class="filter-pill <?= $active ?>"><?= $view->e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <form method="get" action="/admin/members" class="row g-2 mb-4">
        <input type="hidden" name="status" value="<?= $view->e($status ?? '') ?>">
        <div class="col-md-10">
            <input type="search" class="form-control" name="q" value="<?= $view->e($q ?? '') ?>" placeholder="Cari nama, NIM, atau program studi...">
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-outline-forest">Cari</button>
        </div>
    </form>
    <?php if ($items === []): ?>
        <?= $view->partial('components/empty-state', ['title' => 'Tidak ada anggota ditemukan', 'icon' => 'users']) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table rmp-table align-middle mb-0">
                <thead>
                    <tr><th>NIM</th><th>Nama</th><th>Prodi</th><th>No. HP</th><th>Pinjaman Aktif</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $m): ?>
                        <tr>
                            <td class="fw-semibold"><?= $view->e($m['nim']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= $view->e($m['full_name']) ?></div>
                                <div class="small text-muted">@<?= $view->e($m['username']) ?></div>
                            </td>
                            <td><?= $view->e($m['program_name']) ?></td>
                            <td><?= $view->e($m['phone']) ?></td>
                            <td><?= (int) $m['active_loans'] ?></td>
                            <td><?= $view->partial('components/status-badge', ['status' => $m['user_status']]) ?></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="/admin/members/<?= (int) $m['id'] ?>" class="btn btn-outline-forest btn-sm">Detail</a>
                                    <a href="/admin/members/<?= (int) $m['id'] ?>/edit" class="btn btn-outline-forest btn-sm">Ubah</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $view->partial('components/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'totalItems' => $totalItems,
            'baseUrl' => '/admin/members', 'query' => ['q' => $q ?? '', 'status' => $status ?? ''],
        ]) ?>
    <?php endif; ?>
</div>
