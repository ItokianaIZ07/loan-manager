<?php
require_once __DIR__ . '/../partials/helpers.php';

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
<body class="auth-body">
<?php require __DIR__ . '/../partials/icons.php'; ?>
<div class="auth-split">
    <aside class="auth-aside">
        <a class="brand" href="/"><span class="brand-mark">U</span><span><strong>UEMS</strong><small>GESTION DU MATÉRIEL</small></span></a>
        <div class="auth-hero">
            <h2>Empruntez le matériel de l'université, simplement.</h2>
            <p>Un seul endroit pour consulter le catalogue, faire vos demandes et suivre vos retours.</p>
            <ul class="auth-points">
                <li><span class="pt-icon"><?= ui_icon('box') ?></span><div><strong>Catalogue en temps réel</strong><span>La disponibilité de chaque équipement est toujours à jour.</span></div></li>
                <li><span class="pt-icon"><?= ui_icon('clipboard') ?></span><div><strong>Demandes suivies</strong><span>Suivez la validation de votre demande étape par étape.</span></div></li>
                <li><span class="pt-icon"><?= ui_icon('clock') ?></span><div><strong>Échéances claires</strong><span>Ne manquez plus aucune date de retour.</span></div></li>
            </ul>
        </div>
        <small>© <?= date('Y') ?> UEMS · Système de gestion des prêts universitaires</small>
    </aside>

    <main class="auth-main" id="main">
        <div class="auth-wrap">
            <div class="auth-mobile-brand"><a class="brand" href="/"><span class="brand-mark">U</span><span><strong>UEMS</strong><small>GESTION DU MATÉRIEL</small></span></a></div>
            <?php require __DIR__ . '/../partials/flash.php'; ?>
            <?= $content ?? '' ?>
            <p class="auth-legal">Besoin d'aide ? Contactez le responsable du matériel de votre département.</p>
        </div>
    </main>
</div>
<script src="/assets/js/app.js" nonce="<?= e($cspNonce) ?>" defer></script>
</body>
</html>
