<?php
require_once __DIR__ . '/../partials/helpers.php';

/**
 * Formulaire partagé création / modification d'un utilisateur.
 * - création : POST /users
 * - modification : POST /users/{id}/update
 * Variables : $mode ('create'|'edit'), $roles, $departments, $user (édition).
 */
$isEdit = ($mode ?? 'create') === 'edit';
$u = $user ?? [];
$roles = $roles ?? [];
$departments = $departments ?? [];
$action = $isEdit ? '/users/' . (int) $u['id'] . '/update' : '/users';
$isActive = (string) ($u['is_active'] ?? '1') === '1' ? '1' : '0';
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Comptes et accès</p>
        <h1><?= $isEdit ? "Modifier l'utilisateur" : 'Créer un utilisateur' ?></h1>
        <p class="subtitle"><?= $isEdit ? e(ui_full_name($u)) : 'Ajoutez un nouvel utilisateur à la plateforme.' ?></p>
    </div>
</header>

<form class="card form-card" method="post" action="<?= e($action) ?>">
    <div class="card-body">
        <p class="form-section">Identité</p>
        <div class="form-grid">
            <div class="field"><label for="username">Nom d'utilisateur <span class="req">*</span></label><input id="username" name="username" value="<?= e((string) ($u['username'] ?? '')) ?>" maxlength="50" required autocomplete="username" autofocus></div>
            <div class="field"><label for="email">Adresse e-mail <span class="req">*</span></label><input id="email" type="email" name="email" value="<?= e((string) ($u['email'] ?? '')) ?>" required autocomplete="email"></div>
            <div class="field"><label for="first_name">Prénom <span class="req">*</span></label><input id="first_name" name="first_name" value="<?= e((string) ($u['first_name'] ?? '')) ?>" maxlength="100" required autocomplete="given-name"></div>
            <div class="field"><label for="last_name">Nom <span class="req">*</span></label><input id="last_name" name="last_name" value="<?= e((string) ($u['last_name'] ?? '')) ?>" maxlength="100" required autocomplete="family-name"></div>
            <div class="field"><label for="phone">Téléphone</label><input id="phone" type="tel" name="phone" value="<?= e((string) ($u['phone'] ?? '')) ?>" placeholder="034 00 000 00" autocomplete="tel"></div>
            <div class="field"><label for="student_number">Numéro étudiant</label><input id="student_number" name="student_number" value="<?= e((string) ($u['student_number'] ?? '')) ?>" placeholder="Ex : ETU2026001"></div>
        </div>

        <p class="form-section mt-2">Accès</p>
        <div class="form-grid">
            <div class="field">
                <label for="id_role">Rôle <span class="req">*</span></label>
                <select id="id_role" name="id_role" required>
                    <option value="">Choisir un rôle</option>
                    <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>" <?= (int) ($u['id_role'] ?? 0) === (int) $r['id'] ? 'selected' : '' ?>><?= e((string) $r['label']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="id_department">Département</label>
                <select id="id_department" name="id_department">
                    <option value="">Aucun département</option>
                    <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>" <?= (int) ($u['id_department'] ?? 0) === (int) $d['id'] ? 'selected' : '' ?>><?= e((string) $d['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="is_active">État du compte</label>
                <select id="is_active" name="is_active">
                    <option value="1" <?= $isActive === '1' ? 'selected' : '' ?>>Actif</option>
                    <option value="0" <?= $isActive === '0' ? 'selected' : '' ?>>Inactif</option>
                </select>
            </div>
            <?php if (!$isEdit): ?>
                <div class="field">
                    <label for="password">Mot de passe provisoire <span class="req">*</span></label>
                    <div class="input-icon has-toggle"><?= ui_icon('lock') ?><input id="password" type="password" name="password" minlength="8" required autocomplete="new-password"><button type="button" class="toggle-pw" data-toggle-password aria-label="Afficher le mot de passe"><?= ui_icon('eye') ?></button></div>
                    <span class="field-hint">8 caractères minimum.</span>
                </div>
                <div class="field">
                    <label for="password_confirmation">Confirmer le mot de passe <span class="req">*</span></label>
                    <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-footer form-actions" style="margin:0;border-top:1px solid var(--line)">
        <a class="btn btn-secondary" href="<?= $isEdit ? '/users/' . (int) $u['id'] : '/users' ?>">Annuler</a>
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Enregistrer' : 'Créer le compte' ?></button>
    </div>
</form>
