<?php
$page = max(1, (int) ($page ?? 1));
$totalPages = max(1, (int) ($totalPages ?? 1));
$totalItems = (int) ($totalItems ?? 0);
$baseUrl = (string) ($baseUrl ?? '');
$query = is_array($query ?? null) ? $query : [];
$buildUrl = static function (int $targetPage) use ($baseUrl, $query): string {
    $params = array_merge($query, ['page' => $targetPage]);
    $qs = http_build_query(array_filter($params, static fn ($v): bool => $v !== '' && $v !== null));
    return $baseUrl . ($qs !== '' ? '?' . $qs : '');
};
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 no-print">
    <div class="small text-muted">
        Halaman <?= $view->e((string) $page) ?> dari <?= $view->e((string) $totalPages) ?>
        (<?= $view->e((string) $totalItems) ?> data)
    </div>
    <nav aria-label="Navigasi halaman">
        <div class="d-flex gap-2">
            <?php if ($page > 1): ?>
                <a class="btn btn-outline-forest btn-sm" href="<?= $view->e($buildUrl($page - 1)) ?>">Sebelumnya</a>
            <?php else: ?>
                <span class="btn btn-outline-forest btn-sm disabled" aria-disabled="true">Sebelumnya</span>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                <a class="btn btn-outline-forest btn-sm" href="<?= $view->e($buildUrl($page + 1)) ?>">Berikutnya</a>
            <?php else: ?>
                <span class="btn btn-outline-forest btn-sm disabled" aria-disabled="true">Berikutnya</span>
            <?php endif; ?>
        </div>
    </nav>
</div>
