<!DOCTYPE html>
<html lang="id">
<?= $view->partial('components/head', ['pageTitle' => $pageTitle ?? 'Mahasiswa — RUANGMP']) ?>
<body class="d-flex flex-column min-vh-100">
    <?= $view->partial('components/student-topbar', [
        'activeNav' => $activeNav ?? '',
        'authUser' => $authUser ?? [],
        'unreadNotifications' => $unreadNotifications ?? 0,
    ]) ?>
    <main class="container-xl py-4 flex-grow-1 student-main">
        <?= $view->partial('components/flash-message', ['flashes' => $flashes ?? []]) ?>
        <?= $content ?>
    </main>
    <?= $view->partial('components/student-bottom-nav', ['activeNav' => $activeNav ?? '']) ?>
    <?= $view->partial('components/confirm-modal') ?>
    <?= $view->partial('components/footer') ?>
    <script src="<?= $view->asset('js/flash-message.js') ?>"></script>
</body>
</html>
