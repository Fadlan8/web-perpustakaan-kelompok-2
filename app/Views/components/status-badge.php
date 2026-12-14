<?php

use App\Helpers\FormatHelper;

$st = (string) ($status ?? '');
$badgeClass = FormatHelper::statusBadgeClass($st);
$badgeLabel = $label ?? FormatHelper::statusLabel($st);
?>
<span class="badge-status <?= $view->e($badgeClass) ?>"><?= $view->e($badgeLabel) ?></span>
