<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<section class="auth-card error-page">
    <div class="empty-icon"><?= ui_icon('lock') ?></div>
    <div class="error-code">403</div>
    <h1>Accès refusé</h1>
    <p>Vous ne disposez pas des autorisations nécessaires pour consulter cette page.</p>
    <a class="btn btn-primary" href="/dashboard"><?= ui_icon('arrow-left') ?> Retour au tableau de bord</a>
</section>
