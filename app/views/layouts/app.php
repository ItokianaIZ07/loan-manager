<?php
$cspNonce = $cspNonce ?? (\Flight::app()->get('csp_nonce') ?? '');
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
<div class="app-shell">
    <?php $menuType = 'user'; require __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="main-area">
        <?php require __DIR__ . '/../partials/navbar.php'; ?>
        <main class="page-wrap">
            <?php require __DIR__ . '/../partials/flash.php'; ?>
            <?= $content ?? '' ?>
        </main>
        <?php require __DIR__ . '/../partials/footer.php'; ?>
    </div>
</div>
<script src="/assets/js/app.js" nonce="<?= e($cspNonce) ?>"></script>
</body>
</html>
