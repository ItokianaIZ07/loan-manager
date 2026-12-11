<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php $oldInput = $oldInput ?? []; $errors = $errors ?? []; ?>
<section class="auth-card">
    <div class="auth-heading">
        <p class="eyebrow">Espace personnel</p>
        <h1>Content de vous revoir</h1>
        <p>Connectez-vous pour accéder à vos demandes et à vos emprunts.</p>
    </div>

    <form action="/login" method="post" data-disable-on-submit>
        <?php if (isset($errors['form'])): ?><p class="field-error" role="alert"><?= e((string) $errors['form']) ?></p><?php endif; ?>
        <div class="field">
            <label for="email">Adresse e-mail ou nom d'utilisateur</label>
            <div class="input-icon">
                <?= ui_icon('mail') ?>
                <input id="email" type="text" name="email" placeholder="nom@universite.mg" required autofocus autocomplete="username" value="<?= e((string) ($oldInput['email'] ?? '')) ?>" aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>" <?= isset($errors['email']) ? 'aria-describedby="login-email-error"' : '' ?>>
            </div>
            <?php if (isset($errors['email'])): ?><p class="field-error" id="login-email-error"><?= e((string) $errors['email']) ?></p><?php endif; ?>
        </div>

        <div class="field">
            <label for="password">Mot de passe</label>
            <div class="input-icon has-toggle">
                <?= ui_icon('lock') ?>
                <input id="password" type="password" name="password" placeholder="Votre mot de passe" required autocomplete="current-password" aria-invalid="<?= isset($errors['password']) ? 'true' : 'false' ?>" <?= isset($errors['password']) ? 'aria-describedby="login-password-error"' : '' ?>>
                <button type="button" class="toggle-pw" data-toggle-password aria-label="Afficher le mot de passe"><?= ui_icon('eye') ?></button>
            </div>
            <?php if (isset($errors['password'])): ?><p class="field-error" id="login-password-error"><?= e((string) $errors['password']) ?></p><?php endif; ?>
        </div>

        <button class="btn btn-primary btn-lg btn-block" type="submit" data-loading-label="Connexion…">Se connecter <?= ui_icon('arrow-right') ?></button>
    </form>

    <p class="auth-switch">Pas encore de compte ? <a href="/register">Créer un compte</a></p>
</section>
