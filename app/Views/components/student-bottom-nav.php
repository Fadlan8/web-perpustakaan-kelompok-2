<?php
$navKey = (string) ($activeNav ?? '');
$item = static function (string $key, string $href, string $icon, string $label) use ($navKey, $view): string {
    $isActive = $navKey === $key;
    $cls = 'nav-link flex-fill d-flex flex-column align-items-center justify-content-center gap-1';
    $cls .= $isActive ? ' active' : '';
    $aria = $isActive ? ' aria-current="page"' : '';
    return '<a class="' . $cls . '" href="' . $view->e($href) . '"' . $aria . '>'
        . '<i data-lucide="' . $view->e($icon) . '" class="icon-sm"></i>'
        . '<span>' . $view->e($label) . '</span></a>';
};
?>
<nav class="student-bottom-nav fixed-bottom d-flex d-lg-none no-print" aria-label="Navigasi Bawah Mahasiswa">
    <?= $item('dashboard', '/student/dashboard', 'home', 'Beranda') ?>
    <?= $item('catalog', '/student/catalog', 'book-open', 'Katalog') ?>
    <?= $item('loans', '/student/loans', 'arrow-left-right', 'Pinjaman') ?>
    <?= $item('fines', '/student/fines', 'banknote', 'Denda') ?>
    <?= $item('profile', '/student/profile', 'user', 'Profil') ?>
</nav>
