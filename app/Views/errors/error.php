<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $view->e((string) $statusCode) ?> — RUANGMP</title>
    <link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/tokens.css">
    <link rel="stylesheet" href="/assets/css/base.css">
</head>
<body class="bg-cream d-flex align-items-center justify-content-center min-vh-100 p-3">
    <main class="card border shadow-sm p-4 p-md-5 text-center error-card">
        <h1 class="display-5 fw-bold font-serif text-forest mb-2"><?= $view->e((string) $statusCode) ?></h1>
        <p class="text-muted mb-4"><?= $view->e($message !== '' ? $message : 'Terjadi kesalahan.') ?></p>
        <div>
            <a href="/" class="btn btn-forest">Kembali ke Beranda</a>
        </div>
    </main>
</body>
</html>
