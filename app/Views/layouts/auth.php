<!DOCTYPE html>
<html lang="id">
<?= $view->partial('components/head', ['pageTitle' => $pageTitle ?? 'RUANGMP']) ?>
<body class="bg-cream min-vh-100 d-flex align-items-center justify-content-center py-4 px-3">
    <main class="auth-card">
        <div class="text-center mb-3">
            <div class="d-inline-flex align-items-center gap-2 text-forest">
                <span class="bg-white border rounded-circle p-2 shadow-sm d-inline-flex">
                    <i data-lucide="book-open" class="icon-sm"></i>
                </span>
                <span class="font-serif fs-4 fw-bold">RUANGMP</span>
            </div>
        </div>
        <div class="rmp-card p-4 p-md-5">
            <?= $view->partial('components/flash-message', ['flashes' => $flashes ?? []]) ?>
            <?= $content ?>
        </div>
    </main>
    <?= $view->partial('components/footer') ?>
    <script src="<?= $view->asset('js/flash-message.js') ?>"></script>
</body>
</html>
