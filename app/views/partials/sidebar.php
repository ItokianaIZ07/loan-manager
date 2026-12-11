<?php
require_once __DIR__ . '/helpers.php';

$currentUser = ui_user($currentUser ?? null);
$isAdmin = ui_is_admin($currentUser);
$isStaff = ui_is_staff($currentUser);
$path = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/') ?: '/';

// Mêmes entrées de menu et mêmes routes que la version de référence (routes.php).
if ($isAdmin) {
    $sections = [
        'Pilotage' => [
            ['/dashboard', 'dashboard', 'Vue générale'],
        ],
        'Matériel' => [
            ['/equipments', 'box', 'Catalogue'],
            ['/equipments/create', 'plus', 'Ajouter un équipement'],
        ],
        'Prêts' => [
            ['/requests', 'clipboard', 'Demandes'],
            ['/requests/manage', 'check-circle', 'Demandes à traiter'],
            ['/loans', 'repeat', 'Emprunts'],
            ['/returns', 'return', 'Retours'],
        ],
        'Administration' => [
            ['/management', 'tool', 'Gestion des données'],
            ['/users', 'users', 'Utilisateurs'],
        ],
    ];
} else {
    $sections = [
        'Mon espace' => [
            ['/dashboard', 'dashboard', 'Tableau de bord'],
            ['/equipments', 'box', 'Catalogue'],
            ['/requests', 'clipboard', 'Mes demandes'],
            ['/loans', 'repeat', 'Mes emprunts'],
        ],
    ];
    if ($isStaff) {
        $sections['Administration'] = [['/management', 'tool', 'Gestion des données']];
    }
}

// Une seule entrée est active : celle dont l'URL est la plus longue à correspondre au chemin courant.
$activeUrl = null;
foreach ($sections as $items) {
    foreach ($items as [$url]) {
        if (($path === $url || str_starts_with($path, $url . '/')) && strlen($url) > strlen((string) $activeUrl)) {
            $activeUrl = $url;
        }
    }
}
?>
<aside class="sidebar" id="sidebar" aria-label="Navigation principale">
    <a class="brand" href="/dashboard">
        <span class="brand-mark">U</span>
        <span><strong>UEMS</strong><small><?= $isAdmin ? 'ESPACE ADMINISTRATION' : 'PORTAIL UNIVERSITAIRE' ?></small></span>
    </a>

    <nav>
        <?php foreach ($sections as $title => $items): ?>
            <div class="nav-section"><?= e($title) ?></div>
            <div class="nav-menu">
                <?php foreach ($items as [$url, $icon, $label]): ?>
                    <?php $active = $url === $activeUrl; ?>
                    <a class="nav-link<?= $active ? ' active' : '' ?>" href="<?= e($url) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                        <?= ui_icon($icon) ?><span><?= e($label) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <?php if (!$isStaff): ?>
            <div class="help-card">
                <strong><?= ui_icon('help', 'icon-sm') ?> Besoin d'aide ?</strong>
                <p>Un doute sur une demande ou un retour ? Contactez le responsable du matériel.</p>
                <a href="/requests/create">Faire une demande →</a>
            </div>
        <?php endif; ?>
        <div class="sidebar-user">
            <span class="avatar"><?= e(ui_initials($currentUser)) ?></span>
            <span class="sidebar-user-copy">
                <strong><?= e(ui_full_name($currentUser) ?: 'Utilisateur') ?></strong>
                <small><?= e(ui_role_label($currentUser['role_label'] ?? null)) ?></small>
            </span>
            <form action="/logout" method="post">
                <button class="icon-button" type="submit" title="Déconnexion" aria-label="Déconnexion"><?= ui_icon('logout') ?></button>
            </form>
        </div>
    </div>
</aside>
<div class="sidebar-overlay" data-sidebar-close></div>
