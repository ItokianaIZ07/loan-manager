<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<section class="auth-card">
    <div class="auth-heading">
        <p class="eyebrow">Nouveau compte</p>
        <h1>Créer un compte</h1>
        <p>Renseignez vos informations universitaires pour commencer à emprunter.</p>
    </div>

    <?php /* Champs envoyés à POST /register : exactement ceux attendus par AuthController::store (version de référence). */ ?>
    <form action="/register" method="post">
        <div class="form-grid">
            <div class="field">
                <label for="first_name">Prénom <span class="req">*</span></label>
                <input id="first_name" name="first_name" required autocomplete="given-name">
            </div>
            <div class="field">
                <label for="last_name">Nom <span class="req">*</span></label>
                <input id="last_name" name="last_name" required autocomplete="family-name">
            </div>
        </div>

        <div class="field">
            <label for="email">Adresse e-mail <span class="req">*</span></label>
            <input id="email" type="email" name="email" placeholder="nom@universite.mg" required autocomplete="email">
        </div>

        <div class="field">
            <label for="student_number">Numéro étudiant</label>
            <input id="student_number" name="student_number" placeholder="Si applicable">
        </div>

        <div class="field">
            <label for="password">Mot de passe <span class="req">*</span></label>
            <div class="input-icon has-toggle">
                <?= ui_icon('lock') ?>
                <input id="password" type="password" name="password" minlength="8" required autocomplete="new-password" data-password-meter="#pw-meter">
                <button type="button" class="toggle-pw" data-toggle-password aria-label="Afficher le mot de passe"><?= ui_icon('eye') ?></button>
            </div>
            <div class="password-meter" aria-hidden="true"><span id="pw-meter"></span></div>
            <span class="field-hint">8 caractères minimum. Mélangez lettres, chiffres et symboles.</span>
        </div>

        <button class="btn btn-primary btn-lg btn-block" type="submit">Créer mon compte <?= ui_icon('arrow-right') ?></button>
    </form>

    <p class="auth-switch">Vous avez déjà un compte ? <a href="/login">Se connecter</a></p>
</section>
