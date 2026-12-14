<!DOCTYPE html>
<html lang="id">
<?= $view->partial('components/head', ['pageTitle' => $pageTitle ?? 'Admin — RUANGMP']) ?>
<body>
    <div class="admin-shell">
        <aside class="admin-sidebar d-none d-lg-block no-print">
            <?= $view->partial('components/admin-sidebar', ['activeNav' => $activeNav ?? '']) ?>
        </aside>
        <div class="offcanvas offcanvas-start admin-sidebar d-lg-none" tabindex="-1" id="adminSidebarOffcanvas">
            <div class="offcanvas-header border-bottom border-light border-opacity-25">
                <span class="text-white fw-bold font-serif">RUANGMP</span>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
            </div>
            <div class="offcanvas-body p-0">
                <?= $view->partial('components/admin-sidebar', ['activeNav' => $activeNav ?? '']) ?>
            </div>
        </div>
        <div class="admin-content">
            <?= $view->partial('components/admin-topbar', [
                'authUser' => $authUser ?? [],
                'unreadNotifications' => $unreadNotifications ?? 0,
            ]) ?>
            <main class="p-3 p-lg-4 flex-grow-1">
                <?= $view->partial('components/flash-message', ['flashes' => $flashes ?? []]) ?>
                <?= $content ?>
            </main>
        </div>
    </div>
    <?= $view->partial('components/confirm-modal') ?>
    <?= $view->partial('components/footer') ?>
    <script src="<?= $view->asset('js/flash-message.js') ?>"></script>
</body>
</html>
