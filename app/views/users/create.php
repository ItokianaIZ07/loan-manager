<section class="page-heading">
    <div>
        <p class="eyebrow">COMPTES ET ACCÈS</p>
        <h1>Créer un utilisateur</h1>
        <p class="page-description">
            Ajoutez un nouvel utilisateur à la plateforme.
        </p>
    </div>
</section>
<section class="panel form-panel">
    <form method="POST" action="/users">
        <div class="form-grid">
            <label class="field">
                <span>Nom d'utilisateur *</span>
                <input type="text" name="username" placeholder="Ex : Kirito" required maxlength="50"
                    autocomplete="username">
            </label>
            <label class="field">
                <span>Adresse e-mail *</span>
                <input type="email" name="email" placeholder="exemple@email.com" required autocomplete="email">
            </label>
            <label class="field">
                <span>Prénom *</span>
                <input type="text" name="first_name" placeholder="Prénom" required maxlength="100"
                    autocomplete="given-name">
            </label>

            <label class="field">
                <span>Nom *</span>
                <input type="text" name="last_name" placeholder="Nom" required maxlength="100"
                    autocomplete="family-name">
            </label>
            <label class="field">
                <span>Téléphone</span>
                <input type="tel" name="phone" placeholder="Ex : 034 00 000 00" autocomplete="tel">
            </label>
            <label class="field">
                <span>Rôle *</span>
                <select name="id_role" required>
                    <option value="">Choisir un rôle</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= (int) $role['id'] ?>">
                            <?= e($role['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span>Département</span>
                <select name="id_department">
                    <option value="">Aucun département</option>
                    <?php foreach ($departments as $department): ?>
                        <option value="<?= (int) $department['id'] ?>">
                            <?= e($department['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span>Numéro étudiant</span>
                <input type="text" name="student_number" placeholder="Ex : ETU2026001">
            </label>
            <label class="field">
                <span>Mot de passe provisoire *</span>
                <input type="password" name="password" required minlength="8" autocomplete="new-password">
            </label>
            <label class="field">
                <span>Confirmer le mot de passe *</span>
                <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
            </label>
            <label class="field">
                <span>État du compte</span>
                <select name="is_active">
                    <option value="1" selected>Actif</option>
                    <option value="0">Inactif</option>
                </select>
            </label>
        </div>
        <div class="form-actions">
            <a class="btn btn-secondary" href="/users">
                Annuler
            </a>
            <button type="submit" class="btn btn-primary">
                Créer le compte
            </button>
        </div>
    </form>
</section>