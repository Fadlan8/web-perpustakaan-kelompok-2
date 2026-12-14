<?php
$unread = (int) ($unreadNotifications ?? 0);
$displayName = (string) ($authUser['display_name'] ?? 'Admin');
?>
<header class="app-topbar px-3 px-lg-4 d-flex align-items-center justify-content-between gap-2 no-print">
    <div class="d-flex align-items-center gap-2">
        <button
            class="btn btn-outline-forest d-lg-none"
            type="button"
            data-bs-toggle="offcanvas"
            data-bs-target="#adminSidebarOffcanvas"
            aria-label="Buka menu"
        >
            <i data-lucide="menu" class="icon-sm"></i>
        </button>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="/admin/notifications" class="btn btn-outline-forest btn-sm d-inline-flex align-items-center gap-1" aria-label="Notifikasi">
            <i data-lucide="bell" class="icon-sm"></i>
            <?php if ($unread > 0): ?>
                <span class="badge text-bg-danger"><?= $unread ?></span>
            <?php endif; ?>
        </a>
        <a href="/admin/profile" class="btn btn-outline-forest btn-sm d-inline-flex align-items-center gap-2">
            <span><?= $view->e($displayName) ?></span>
            <span class="badge-status badge-status-success">Admin</span>
        </a>
        <form method="post" action="/logout" class="m-0">
            <?= $view->csrfField() ?>
            <button type="submit" class="btn btn-soft-danger btn-sm">Logout</button>
        </form>
    </div>
</header>
