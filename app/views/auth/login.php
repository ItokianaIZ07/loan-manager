<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<section class="auth-card">
    <div class="auth-heading">
        <p class="eyebrow">Espace personnel</p>
        <h1>Content de vous revoir</h1>
        <p>Connectez-vous pour accéder à vos demandes et à vos emprunts.</p>
    </div>

    <form action="/login" method="post">
        <div class="field">
            <label for="email">Adresse e-mail</label>
            <div class="input-icon">
                <?= ui_icon('mail') ?>
                <input id="email" type="email" name="email" placeholder="nom@universite.mg" required autofocus autocomplete="username" value="admin@universite.mg">
            </div>
        </div>

        <div class="field">
            <label for="password">Mot de passe</label>
            <div class="input-icon has-toggle">
                <?= ui_icon('lock') ?>
                <input id="password" type="password" name="password" placeholder="Votre mot de passe" required autocomplete="current-password" value="password123">
                <button type="button" class="toggle-pw" data-toggle-password aria-label="Afficher le mot de passe"><?= ui_icon('eye') ?></button>
            </div>
        </div>

        <button class="btn btn-primary btn-lg btn-block" type="submit">Se connecter <?= ui_icon('arrow-right') ?></button>
    </form>

    <p class="auth-switch">Pas encore de compte ? <a href="/register">Créer un compte</a></p>
</section>
