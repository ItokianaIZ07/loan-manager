<?php
require_once __DIR__ . '/../partials/helpers.php';
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Votre espace</p>
        <h1>Mon profil</h1>
        <p class="subtitle">Consultez et mettez à jour votre nom et votre adresse e-mail.</p>
    </div>
</header>

<form class="card form-card" method="post" action="/profile">
    <div class="card-body">
        <p class="form-section">Informations personnelles</p>
        <div class="form-grid">
            <div class="field">
                <label for="first_name">Prénom <span class="req">*</span></label>
                <input id="first_name" name="first_name" value="<?= e((string) ($user['first_name'] ?? '')) ?>" maxlength="100" required autocomplete="given-name">
            </div>
            <div class="field">
                <label for="last_name">Nom <span class="req">*</span></label>
                <input id="last_name" name="last_name" value="<?= e((string) ($user['last_name'] ?? '')) ?>" maxlength="100" required autocomplete="family-name">
            </div>
            <div class="field">
                <label for="email">Adresse e-mail <span class="req">*</span></label>
                <input id="email" type="email" name="email" value="<?= e((string) ($user['email'] ?? '')) ?>" required autocomplete="email">
            </div>
        </div>
    </div>
    <div class="card-footer form-actions" style="margin:0;border-top:1px solid var(--line)">
        <a class="btn btn-secondary" href="/dashboard">Annuler</a>
        <button class="btn btn-primary" type="submit">Enregistrer</button>
    </div>
</form>

<section class="card form-card" aria-labelledby="password-section-title">
    <div class="card-body">
        <p class="form-section" id="password-section-title">Changer le mot de passe</p>
        <p class="text-muted mb-2">Saisissez votre mot de passe actuel et choisissez un mot de passe d’au moins 8 caractères.</p>
        <form method="post" action="/profile/password">
            <div class="form-grid">
                <div class="field">
                    <label for="current_password">Mot de passe actuel <span class="req">*</span></label>
                    <input id="current_password" type="password" name="current_password" required autocomplete="current-password">
                </div>
                <div class="field">
                    <label for="new_password">Nouveau mot de passe <span class="req">*</span></label>
                    <input id="new_password" type="password" name="new_password" minlength="8" required autocomplete="new-password">
                </div>
                <div class="field">
                    <label for="password_confirmation">Confirmer le nouveau mot de passe <span class="req">*</span></label>
                    <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
                </div>
            </div>
            <div class="form-actions mt-2">
                <button class="btn btn-primary" type="submit">Changer le mot de passe</button>
            </div>
        </form>
    </div>
</section>
