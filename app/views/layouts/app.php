<?php
require_once __DIR__ . '/../partials/helpers.php';

$cspNonce = $cspNonce ?? (\Flight::app()->get('csp_nonce') ?? '');
$currentUser = ui_user($currentUser ?? null);
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'UEMS') ?> · UEMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<?php require __DIR__ . '/../partials/icons.php'; ?>
<a class="skip-link" href="#main">Aller au contenu</a>
<div class="app-shell">
    <?php require __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="main-area">
        <?php require __DIR__ . '/../partials/navbar.php'; ?>
        <main class="page-wrap" id="main">
            <?php require __DIR__ . '/../partials/flash.php'; ?>
            <?= $content ?? '' ?>
        </main>
        <?php require __DIR__ . '/../partials/footer.php'; ?>
    </div>
</div>

<!-- Boîte de confirmation partagée (formulaires avec data-confirm) -->
<dialog class="modal" id="confirm-dialog" aria-labelledby="confirm-title">
    <div class="modal-header">
        <span class="modal-icon"><?= ui_icon('help', 'icon-lg') ?></span>
        <div><h3 id="confirm-title" data-confirm-title>Confirmer l'action</h3><p data-confirm-text></p></div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-modal-close>Annuler</button>
        <button type="button" class="btn btn-primary" data-confirm-ok>Confirmer</button>
    </div>
</dialog>

<script src="/assets/js/app.js" nonce="<?= e($cspNonce) ?>" defer></script>
</body>
</html>
