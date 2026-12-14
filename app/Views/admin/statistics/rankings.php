<div class="row g-4">
    <div class="col-lg-6">
        <div class="rmp-card p-4 h-100">
            <h2 class="section-title mb-3">Buku Terpopuler</h2>
            <?php if ($stats['popular_books'] === []): ?>
                <p class="text-muted mb-0">Belum ada data.</p>
            <?php else: ?>
                <table class="table rmp-table mb-0">
                    <thead><tr><th>Judul</th><th>Penulis</th><th>Dipinjam</th></tr></thead>
                    <tbody>
                        <?php foreach ($stats['popular_books'] as $b): ?>
                            <tr>
                                <td><?= $view->e($b['title']) ?></td>
                                <td><?= $view->e($b['author']) ?></td>
                                <td class="fw-bold"><?= (int) $b['pickups'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="rmp-card p-4 h-100">
            <h2 class="section-title mb-3">Anggota Paling Aktif</h2>
            <?php if ($stats['active_members'] === []): ?>
                <p class="text-muted mb-0">Belum ada data.</p>
            <?php else: ?>
                <table class="table rmp-table mb-0">
                    <thead><tr><th>NIM</th><th>Nama</th><th>Pinjaman</th></tr></thead>
                    <tbody>
                        <?php foreach ($stats['active_members'] as $m): ?>
                            <tr>
                                <td><?= $view->e($m['nim']) ?></td>
                                <td><?= $view->e($m['full_name']) ?></td>
                                <td class="fw-bold"><?= (int) $m['pickups'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
