<?php if (!empty($items)): ?>
    <nav aria-label="Breadcrumb" class="mb-3 no-print">
        <ol class="breadcrumb mb-0 small">
            <?php foreach ($items as $idx => $item): ?>
                <?php $isLast = $idx === count($items) - 1; ?>
                <li class="breadcrumb-item <?= $isLast ? 'active' : '' ?>" <?= $isLast ? 'aria-current="page"' : '' ?>>
                    <?php if (!$isLast && !empty($item['url'])): ?>
                        <a href="<?= $view->e($item['url']) ?>"><?= $view->e($item['label']) ?></a>
                    <?php else: ?>
                        <?= $view->e($item['label']) ?>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </nav>
<?php endif; ?>
