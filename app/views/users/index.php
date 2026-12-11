<?php
require_once __DIR__ . '/../partials/helpers.php';

// UserController::index() envoie : $users, $roles, $departments, $filters (search, role_id, department_id, is_active),
// $perPage, $page, $totalPages, $total.
$users = $users ?? [];
$roles = $roles ?? [];
$departments = $departments ?? [];
$filters = array_merge(['search' => '', 'role_id' => '', 'department_id' => '', 'is_active' => ''], $filters ?? []);
$perPage = (int) ($perPage ?? 10);
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$total = (int) ($total ?? count($users));

$query = [
    'search'        => $filters['search'],
    'role_id'       => $filters['role_id'],
    'department_id' => $filters['department_id'],
    'is_active'     => $filters['is_active'],
    'per_page'      => $perPage !== 10 ? $perPage : null,
];
$hasFilter = ($filters['search'] !== '' || $filters['role_id'] !== '' || $filters['department_id'] !== '' || $filters['is_active'] !== '');
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Comptes et accès</p>
        <h1>Utilisateurs</h1>
        <p class="subtitle">Consultez et gérez les comptes de la plateforme.</p>
    </div>
    <div class="page-actions"><a class="btn btn-primary" href="/users/create"><?= ui_icon('plus') ?> Nouvel utilisateur</a></div>
</header>

<form class="toolbar" method="get" action="/users" data-live-filter="#users-results" role="search">
    <label class="search-box"><?= ui_icon('search') ?><input type="search" name="search" value="<?= e((string) $filters['search']) ?>" placeholder="Nom, prénom, username, email…" aria-label="Rechercher"></label>
    <select class="select" name="role_id" aria-label="Rôle">
        <option value="">Tous les rôles</option>
        <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>" <?= (string) $filters['role_id'] === (string) $r['id'] ? 'selected' : '' ?>><?= e(ui_role_label($r['label'])) ?></option><?php endforeach; ?>
    </select>
    <select class="select" name="department_id" aria-label="Département">
        <option value="">Tous les départements</option>
        <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>" <?= (string) $filters['department_id'] === (string) $d['id'] ? 'selected' : '' ?>><?= e((string) $d['name']) ?></option><?php endforeach; ?>
    </select>
    <select class="select" name="is_active" aria-label="État du compte">
        <option value="" <?= $filters['is_active'] === '' ? 'selected' : '' ?>>Tous les états</option>
        <option value="1" <?= (string) $filters['is_active'] === '1' ? 'selected' : '' ?>>Actifs</option>
        <option value="0" <?= (string) $filters['is_active'] === '0' ? 'selected' : '' ?>>Inactifs</option>
    </select>
    <select class="select" name="per_page" aria-label="Résultats par page">
        <?php foreach ([5, 10, 20, 50] as $size): ?><option value="<?= $size ?>" <?= $perPage === $size ? 'selected' : '' ?>><?= $size ?> / page</option><?php endforeach; ?>
    </select>
    <noscript><button class="btn btn-secondary" type="submit">Rechercher</button></noscript>
    <?php if ($hasFilter): ?><a class="catalog-reset" href="/users" data-reset>Réinitialiser</a><?php endif; ?>
</form>

<div id="users-results">
    <section class="card">
        <?php if (empty($users)): ?>
            <div class="empty-state"><div class="empty-icon"><?= ui_icon('users') ?></div><h3>Aucun utilisateur trouvé</h3><p>Aucun utilisateur ne correspond à votre recherche.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Utilisateur</th><th>Nom complet</th><th>Rôle</th><th>Département</th><th>État</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div class="cell-user"><span class="avatar avatar-sm"><?= e(ui_initials($u)) ?></span>
                                    <div><a class="link" href="/users/<?= (int) $u['id'] ?>"><?= e((string) $u['username']) ?></a><span class="cell-sub"><?= e((string) $u['email']) ?></span></div>
                                </div>
                            </td>
                            <td><?= e(ui_full_name($u)) ?></td>
                            <td><?= ui_badge($u['role_label'], ui_role_label($u['role_label']), 'neutral') ?></td>
                            <td><?= e((string) ($u['department_name'] ?? 'Non attribué')) ?></td>
                            <td><?= (int) $u['is_active'] === 1 ? ui_badge('ACTIF', 'Actif', 'success') : ui_badge('INACTIF', 'Inactif', 'danger') ?></td>
                            <td class="actions"><a class="row-link" href="/users/<?= (int) $u['id'] ?>">Voir <?= ui_icon('arrow-right', 'icon-sm') ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= ui_pagination($page, $totalPages, $total, '/users', $query, 'utilisateur(s)') ?>
        <?php endif; ?>
    </section>
</div>
