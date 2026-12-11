<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<section class="auth-card error-page">
    <div class="empty-icon"><?= ui_icon('search') ?></div>
    <div class="error-code">404</div>
    <h1>Page introuvable</h1>
    <p>La page demandée n'existe pas ou a été déplacée.</p>
    <a class="btn btn-primary" href="/dashboard"><?= ui_icon('arrow-left') ?> Retour au tableau de bord</a>
</section>
