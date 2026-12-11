<?php
require_once __DIR__ . '/helpers.php';

$flashes = [
    'success' => $_SESSION['flash_success'] ?? null,
    'error'   => $_SESSION['flash_error'] ?? null,
    'warning' => $_SESSION['flash_warning'] ?? null,
    'info'    => $_SESSION['flash_info'] ?? null,
];
unset($_SESSION['flash_success'], $_SESSION['flash_error'], $_SESSION['flash_warning'], $_SESSION['flash_info']);

$flashIcons = ['success' => 'check-circle', 'error' => 'alert', 'warning' => 'alert', 'info' => 'info'];
foreach ($flashes as $flashType => $flashMessage):
    if (!$flashMessage) { continue; }
?>
<div class="alert alert-<?= e($flashType) ?>" role="<?= $flashType === 'error' ? 'alert' : 'status' ?>"<?= $flashType === 'success' ? ' data-autohide' : '' ?>>
    <?= ui_icon($flashIcons[$flashType]) ?>
    <div class="alert-body"><?= e((string) $flashMessage) ?></div>
    <button type="button" class="alert-close" data-dismiss aria-label="Fermer"><?= ui_icon('x', 'icon-sm') ?></button>
</div>
<?php endforeach; ?>
