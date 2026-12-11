<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<section class="auth-card error-page">
    <div class="empty-icon"><?= ui_icon('alert') ?></div>
    <div class="error-code">500</div>
    <h1>Erreur serveur</h1>
    <p>Une erreur inattendue est survenue. Réessayez dans quelques instants.</p>
    <a class="btn btn-primary" href="/dashboard"><?= ui_icon('arrow-left') ?> Retour au tableau de bord</a>
</section>
