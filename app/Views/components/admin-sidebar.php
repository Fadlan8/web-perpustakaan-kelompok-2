<?php
$navKey = (string) ($activeNav ?? '');
$item = static function (string $key, string $href, string $icon, string $label) use ($navKey, $view): string {
    $isActive = $navKey === $key;
    $cls = 'nav-link' . ($isActive ? ' active' : '');
    $aria = $isActive ? ' aria-current="page"' : '';
    return '<a class="' . $cls . '" href="' . $view->e($href) . '"' . $aria . '>'
        . '<i data-lucide="' . $view->e($icon) . '" class="icon-sm"></i><span>' . $view->e($label) . '</span></a>';
};
?>
<div class="p-3 d-flex flex-column h-100">
    <a href="/admin/dashboard" class="d-flex align-items-center gap-2 text-white text-decoration-none px-2 py-2 mb-3">
        <span class="bg-white text-forest rounded-circle d-inline-flex align-items-center justify-content-center p-2">
            <i data-lucide="book-open" class="icon-sm"></i>
        </span>
        <span>
            <strong class="d-block fs-5 lh-1">RUANGMP</strong>
            <small class="opacity-75">Panel Admin</small>
        </span>
    </a>
    <nav class="nav flex-column gap-1" aria-label="Navigasi Admin">
        <?= $item('dashboard', '/admin/dashboard', 'home', 'Dashboard') ?>
        <div class="sidebar-section-label">Data Master</div>
        <?= $item('books', '/admin/books', 'book-open', 'Buku') ?>
        <?= $item('categories', '/admin/categories', 'tags', 'Kategori') ?>
        <?= $item('members', '/admin/members', 'users', 'Anggota') ?>
        <?= $item('study-programs', '/admin/study-programs', 'graduation-cap', 'Program Studi') ?>
        <div class="sidebar-section-label">Transaksi</div>
        <?= $item('loans', '/admin/loans', 'arrow-left-right', 'Peminjaman') ?>
        <?= $item('returns', '/admin/returns', 'rotate-ccw', 'Pengembalian') ?>
        <?= $item('extensions', '/admin/extensions', 'clock', 'Perpanjangan') ?>
        <?= $item('fines', '/admin/fines', 'banknote', 'Denda') ?>
        <div class="sidebar-section-label">Sistem</div>
        <?= $item('statistics', '/admin/statistics', 'bar-chart-2', 'Statistik') ?>
        <?= $item('reports', '/admin/reports', 'file-text', 'Laporan') ?>
        <?= $item('settings', '/admin/settings', 'sliders', 'Pengaturan') ?>
        <?= $item('audit-logs', '/admin/audit-logs', 'shield-check', 'Audit Log') ?>
    </nav>
</div>
