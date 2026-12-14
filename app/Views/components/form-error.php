<?php if (!empty($errors[$field])): ?>
    <div class="invalid-feedback d-block"><?= $view->e($errors[$field]) ?></div>
<?php endif; ?>
