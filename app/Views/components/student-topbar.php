<?php
$navKey = (string) ($activeNav ?? '');
$unread = (int) ($unreadNotifications ?? 0);
$link = static function (string $key, string $href, string $label) use ($navKey, $view): string {
    $isActive = $navKey === $key;
    $cls = 'nav-link' . ($isActive ? ' active' : '');
    $aria = $isActive ? ' aria-current="page"' : '';
    return '<a class="' . $cls . '" href="' . $view->e($href) . '"' . $aria . '>' . $view->e($label) . '</a>';
};
?>
<header class="student-topbar sticky-top no-print">
    <div class="container-xl py-2 d-flex align-items-center justify-content-between gap-3">
        <a href="/student/dashboard" class="d-flex align-items-center gap-2 text-forest text-decoration-none">
            <span class="bg-cream border rounded-circle d-inline-flex p-2">
                <i data-lucide="book-open" class="icon-sm"></i>
            </span>
            <strong class="font-serif fs-5">RUANGMP</strong>
        </a>
        <nav class="d-none d-lg-flex align-items-center gap-1" aria-label="Navigasi Mahasiswa">
            <?= $link('dashboard', '/student/dashboard', 'Beranda') ?>
            <?= $link('catalog', '/student/catalog', 'Katalog') ?>
            <?= $link('requests', '/student/requests', 'Pengajuan') ?>
            <?= $link('loans', '/student/loans', 'Pinjaman') ?>
            <?= $link('history', '/student/history', 'Riwayat') ?>
            <?= $link('fines', '/student/fines', 'Denda') ?>
        </nav>
        <div class="d-flex align-items-center gap-2">
            <a href="/student/notifications" class="btn btn-outline-forest btn-sm d-inline-flex align-items-center gap-1" aria-label="Notifikasi">
                <i data-lucide="bell" class="icon-sm"></i>
                <?php if ($unread > 0): ?>
                    <span class="badge text-bg-danger"><?= $unread ?></span>
                <?php endif; ?>
            </a>
            <a href="/student/profile" class="btn btn-outline-forest btn-sm d-none d-lg-inline-flex align-items-center gap-1">
                <i data-lucide="user" class="icon-sm"></i>
                <span><?= $view->e($authUser['display_name'] ?? 'Profil') ?></span>
            </a>
            <form method="post" action="/logout" class="m-0">
                <?= $view->csrfField() ?>
                <button type="submit" class="btn btn-soft-danger btn-sm">Logout</button>
            </form>
        </div>
    </div>
</header>
