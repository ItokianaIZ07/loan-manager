<?php
require_once __DIR__ . '/../partials/helpers.php';

// UserController::show() envoie $user (id, username, first_name, last_name, email, phone, student_number,
// role_label, department_name, is_active, created_at).
$active = (int) ($user['is_active'] ?? 0) === 1;
?>
<header class="page-header">
    <div class="detail-hero">
        <span class="avatar avatar-lg"><?= e(ui_initials($user)) ?></span>
        <div>
            <p class="eyebrow">Utilisateur #<?= (int) $user['id'] ?></p>
            <h1><?= e(ui_full_name($user)) ?></h1>
            <p class="subtitle"><?= ui_badge($user['role_label'], ui_role_label($user['role_label']), 'neutral') ?> &nbsp; <?= $active ? ui_badge('ACTIF', 'Compte actif', 'success') : ui_badge('INACTIF', 'Compte inactif', 'danger') ?></p>
        </div>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="/users"><?= ui_icon('arrow-left') ?> Utilisateurs</a>
        <a class="btn btn-secondary" href="/users/<?= (int) $user['id'] ?>/edit"><?= ui_icon('edit') ?> Modifier</a>
    </div>
</header>

<div class="grid grid-main-wide">
    <section class="card">
        <div class="card-header"><h2>Informations</h2></div>
        <div class="card-body">
            <dl class="kv">
                <div class="kv-row"><dt>Prénom</dt><dd><?= e((string) $user['first_name']) ?></dd></div>
                <div class="kv-row"><dt>Nom</dt><dd><?= e((string) $user['last_name']) ?></dd></div>
                <div class="kv-row"><dt>Nom d'utilisateur</dt><dd><?= e((string) $user['username']) ?></dd></div>
                <div class="kv-row"><dt>Adresse e-mail</dt><dd><?= e((string) $user['email']) ?></dd></div>
                <div class="kv-row"><dt>Téléphone</dt><dd><?= !empty($user['phone']) ? e((string) $user['phone']) : 'Non renseigné' ?></dd></div>
                <div class="kv-row"><dt>Numéro étudiant</dt><dd><?= !empty($user['student_number']) ? e((string) $user['student_number']) : 'Non applicable' ?></dd></div>
                <div class="kv-row"><dt>Rôle</dt><dd><?= e((string) $user['role_label']) ?></dd></div>
                <div class="kv-row"><dt>Département</dt><dd><?= !empty($user['department_name']) ? e((string) $user['department_name']) : 'Non affecté' ?></dd></div>
                <div class="kv-row"><dt>Date de création</dt><dd><?= !empty($user['created_at']) ? e(ui_date($user['created_at'], true)) : 'Non disponible' ?></dd></div>
            </dl>
        </div>
    </section>
    <?php /* Compteurs facultatifs : affichés seulement si le contrôleur envoie $counts. */ ?>
    <?php if (isset($counts)): ?>
        <aside>
            <div class="stats-grid" style="grid-template-columns:1fr 1fr">
                <div class="stat-card"><div class="stat-top"><span>Demandes</span><span class="stat-icon blue"><?= ui_icon('clipboard') ?></span></div><div class="stat-value"><?= (int) ($counts['requests'] ?? 0) ?></div></div>
                <div class="stat-card"><div class="stat-top"><span>Emprunts</span><span class="stat-icon purple"><?= ui_icon('repeat') ?></span></div><div class="stat-value"><?= (int) ($counts['loans'] ?? 0) ?></div></div>
            </div>
        </aside>
    <?php endif; ?>
</div>
