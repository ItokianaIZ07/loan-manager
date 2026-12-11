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
$oldInput = $oldInput ?? [];
$errors = $errors ?? [];
$value = static fn(string $field): string => (string) ($oldInput[$field] ?? $u[$field] ?? '');
$action = $isEdit ? '/users/' . (int) $u['id'] . '/update' : '/users';
$isActive = $value('is_active') !== '' ? $value('is_active') : '1';
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Comptes et accès</p>
        <h1><?= $isEdit ? "Modifier l'utilisateur" : 'Créer un utilisateur' ?></h1>
        <p class="subtitle"><?= $isEdit ? e(ui_full_name($u)) : 'Ajoutez un nouvel utilisateur à la plateforme.' ?></p>
    </div>
</header>

<form class="card form-card" method="post" action="<?= e($action) ?>" data-disable-on-submit>
    <div class="card-body">
        <?php if (isset($errors['form'])): ?><p class="field-error" role="alert"><?= e((string) $errors['form']) ?></p><?php endif; ?>
        <p class="form-section">Identité</p>
        <div class="form-grid">
            <div class="field"><label for="username">Nom d'utilisateur <span class="req">*</span></label><input id="username" name="username" value="<?= e($value('username')) ?>" maxlength="50" required autocomplete="username" autofocus aria-invalid="<?= isset($errors['username']) ? 'true' : 'false' ?>" <?= isset($errors['username']) ? 'aria-describedby="user-username-error"' : '' ?>><?php if (isset($errors['username'])): ?><p class="field-error" id="user-username-error"><?= e((string) $errors['username']) ?></p><?php endif; ?></div>
            <div class="field"><label for="email">Adresse e-mail <span class="req">*</span></label><input id="email" type="email" name="email" value="<?= e($value('email')) ?>" maxlength="254" required autocomplete="email" aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>" <?= isset($errors['email']) ? 'aria-describedby="user-email-error"' : '' ?>><?php if (isset($errors['email'])): ?><p class="field-error" id="user-email-error"><?= e((string) $errors['email']) ?></p><?php endif; ?></div>
            <div class="field"><label for="first_name">Prénom <span class="req">*</span></label><input id="first_name" name="first_name" value="<?= e($value('first_name')) ?>" maxlength="100" required autocomplete="given-name" aria-invalid="<?= isset($errors['first_name']) ? 'true' : 'false' ?>" <?= isset($errors['first_name']) ? 'aria-describedby="user-first-name-error"' : '' ?>><?php if (isset($errors['first_name'])): ?><p class="field-error" id="user-first-name-error"><?= e((string) $errors['first_name']) ?></p><?php endif; ?></div>
            <div class="field"><label for="last_name">Nom <span class="req">*</span></label><input id="last_name" name="last_name" value="<?= e($value('last_name')) ?>" maxlength="100" required autocomplete="family-name" aria-invalid="<?= isset($errors['last_name']) ? 'true' : 'false' ?>" <?= isset($errors['last_name']) ? 'aria-describedby="user-last-name-error"' : '' ?>><?php if (isset($errors['last_name'])): ?><p class="field-error" id="user-last-name-error"><?= e((string) $errors['last_name']) ?></p><?php endif; ?></div>
            <div class="field"><label for="phone">Téléphone</label><input id="phone" type="tel" name="phone" value="<?= e($value('phone')) ?>" maxlength="50" placeholder="034 00 000 00" autocomplete="tel" aria-invalid="<?= isset($errors['phone']) ? 'true' : 'false' ?>" <?= isset($errors['phone']) ? 'aria-describedby="user-phone-error"' : '' ?>><?php if (isset($errors['phone'])): ?><p class="field-error" id="user-phone-error"><?= e((string) $errors['phone']) ?></p><?php endif; ?></div>
            <div class="field"><label for="student_number">Numéro étudiant</label><input id="student_number" name="student_number" value="<?= e($value('student_number')) ?>" maxlength="50" placeholder="Ex : ETU2026001" aria-invalid="<?= isset($errors['student_number']) ? 'true' : 'false' ?>" <?= isset($errors['student_number']) ? 'aria-describedby="user-student-number-error"' : '' ?>><?php if (isset($errors['student_number'])): ?><p class="field-error" id="user-student-number-error"><?= e((string) $errors['student_number']) ?></p><?php endif; ?></div>
        </div>

        <p class="form-section mt-2">Accès</p>
        <div class="form-grid">
            <div class="field">
                <label for="id_role">Rôle <span class="req">*</span></label>
                <select id="id_role" name="id_role" required aria-invalid="<?= isset($errors['id_role']) ? 'true' : 'false' ?>" <?= isset($errors['id_role']) ? 'aria-describedby="user-role-error"' : '' ?>>
                    <option value="">Choisir un rôle</option>
                    <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>" <?= $value('id_role') === (string) $r['id'] || (!$oldInput && (int) ($u['id_role'] ?? 0) === (int) $r['id']) ? 'selected' : '' ?>><?= e((string) $r['label']) ?></option><?php endforeach; ?>
                </select>
                <?php if (isset($errors['id_role'])): ?><p class="field-error" id="user-role-error"><?= e((string) $errors['id_role']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="id_department">Département</label>
                <select id="id_department" name="id_department" aria-invalid="<?= isset($errors['id_department']) ? 'true' : 'false' ?>" <?= isset($errors['id_department']) ? 'aria-describedby="user-department-error"' : '' ?>>
                    <option value="">Aucun département</option>
                    <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>" <?= $value('id_department') === (string) $d['id'] || (!$oldInput && (int) ($u['id_department'] ?? 0) === (int) $d['id']) ? 'selected' : '' ?>><?= e((string) $d['name']) ?></option><?php endforeach; ?>
                </select>
                <?php if (isset($errors['id_department'])): ?><p class="field-error" id="user-department-error"><?= e((string) $errors['id_department']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="is_active">État du compte</label>
                <select id="is_active" name="is_active" aria-invalid="<?= isset($errors['is_active']) ? 'true' : 'false' ?>" <?= isset($errors['is_active']) ? 'aria-describedby="user-active-error"' : '' ?>>
                    <option value="1" <?= $isActive === '1' ? 'selected' : '' ?>>Actif</option>
                    <option value="0" <?= $isActive === '0' ? 'selected' : '' ?>>Inactif</option>
                </select>
                <?php if (isset($errors['is_active'])): ?><p class="field-error" id="user-active-error"><?= e((string) $errors['is_active']) ?></p><?php endif; ?>
            </div>
            <?php if (!$isEdit): ?>
                <div class="field">
                    <label for="password">Mot de passe provisoire <span class="req">*</span></label>
                    <div class="input-icon has-toggle"><?= ui_icon('lock') ?><input id="password" type="password" name="password" minlength="8" required autocomplete="new-password"><button type="button" class="toggle-pw" data-toggle-password aria-label="Afficher le mot de passe"><?= ui_icon('eye') ?></button></div>
                    <span class="field-hint">8 caractères minimum.</span>
                    <?php if (isset($errors['password'])): ?><p class="field-error" id="user-password-error"><?= e((string) $errors['password']) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="password_confirmation">Confirmer le mot de passe <span class="req">*</span></label>
                    <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
                    <?php if (isset($errors['password_confirmation'])): ?><p class="field-error" id="user-password-confirmation-error"><?= e((string) $errors['password_confirmation']) ?></p><?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-footer form-actions" style="margin:0;border-top:1px solid var(--line)">
        <a class="btn btn-secondary" href="<?= $isEdit ? '/users/' . (int) $u['id'] : '/users' ?>">Annuler</a>
        <button class="btn btn-primary" type="submit" data-loading-label="<?= $isEdit ? 'Enregistrement…' : 'Création…' ?>"><?= $isEdit ? 'Enregistrer' : 'Créer le compte' ?></button>
    </div>
</form>
