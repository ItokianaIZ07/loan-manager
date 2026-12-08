<?php
$isAdmin = ($_SESSION['user'])['role_label'] === 'ADMINISTRATEUR';
$isStaff = \app\services\Access::isStaff($_SESSION['user'] ?? null);
$links = $isAdmin ? [
    ['/dashboard', '▦', 'Vue générale'],
    ['/equipments/create', '＋', 'Ajouter un équipement'],
    ['/equipments', '▤', 'Inventaire'],
    ['/management', '⚙', 'Gestion des données'],
    ['/requests', '⇄', 'Demandes'],
    ['/requests/manage', '⇄', 'Demandes à traiter'],
    ['/loans', '⌁', 'Emprunts'],
    ['/returns', '↩', 'Retours'],
    ['/users', '♙', 'Utilisateurs']
] : [
    ['/dashboard', '▦', 'Tableau de bord'],
    ['/equipments', '▤', 'Catalogue'],
    ['/requests', '⇄', 'Mes demandes'],
    ['/loans', '⌁', 'Mes emprunts']
];
if ($isStaff && !$isAdmin) {
    $links[] = ['/management', '⚙', 'Gestion des données'];
}
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= $isAdmin ? '/dashboard' : '/dashboard' ?>">
        <span class="brand-mark">U</span>
        <span><strong>UEMS</strong><small><?= $isAdmin ? 'ESPACE ADMINISTRATION' : 'PORTAIL UNIVERSITAIRE' ?></small></span>
    </a>
    <div class="workspace-label">ESPACE DE TRAVAIL</div>
    <nav class="nav-menu">
        <?php foreach ($links as [$url, $icon, $label]): ?>
            <a class="nav-link <?= ($_SERVER['REQUEST_URI'] ?? '') === $url ? 'active' : '' ?>" href="<?= e($url) ?>">
                <span class="nav-icon"><?= e($icon) ?></span><?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <!-- <div class="help-card">
            <div class="help-icon">?</div>
            <strong>Besoin d'aide ?</strong>
            <p>Contactez le responsable du matériel pour toute question.</p>
            <a class="text-button" href="mailto:materiel@universite.mg">Contacter le support →</a>
        </div> -->
        <div class="profile-mini">
            <span class="avatar"><?= e(strtoupper(substr(($currentUser['first_name'] ?? 'U'), 0, 1))) ?></span>
            <span class="profile-copy">
                <strong><?= e(($currentUser['first_name'] ?? 'Utilisateur') . ' ' . ($currentUser['last_name'] ?? '')) ?></strong>
                <small><?= e($currentUser['role'] ?? 'Utilisateur') ?></small>
            </span>
            <div class="more"  title="Déconnexion" aria-label="Déconnexion">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
            </div>
        </div>
    </div>
</aside>
<div class="sidebar-overlay" data-sidebar-close></div>