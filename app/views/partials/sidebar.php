<?php
$isAdmin = ($menuType ?? 'user') === 'admin';
$links = $isAdmin ? [
    ['/admin/dashboard','▦','Vue générale'],
    ['/admin/equipments/create','＋','Ajouter un équipement'],
    ['/admin/units','▤','Inventaire'],
    ['/admin/requests','⇄','Demandes à traiter'],
    ['/loans','⌁','Emprunts'],
    ['/admin/returns','↩','Retours'],
    ['/admin/users','♙','Utilisateurs']
] : [
    ['/dashboard','▦','Tableau de bord'],
    ['/equipments','▤','Catalogue'],
    ['/requests','⇄','Mes demandes'],
    ['/loans','⌁','Mes emprunts']
];
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= $isAdmin ? '/admin/dashboard' : '/dashboard' ?>">
        <span class="brand-mark">U</span>
        <span><strong>UEMS</strong><small><?= $isAdmin ? 'ESPACE ADMINISTRATION' : 'PORTAIL UNIVERSITAIRE' ?></small></span>
    </a>
    <div class="workspace-label">ESPACE DE TRAVAIL</div>
    <nav class="nav-menu">
        <?php foreach ($links as [$url,$icon,$label]): ?>
            <a class="nav-link <?= ($_SERVER['REQUEST_URI'] ?? '') === $url ? 'active' : '' ?>" href="<?= e($url) ?>">
                <span class="nav-icon"><?= e($icon) ?></span><?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <div class="help-card">
            <div class="help-icon">?</div>
            <strong>Besoin d'aide ?</strong>
            <p>Contactez le responsable du matériel pour toute question.</p>
            <a class="text-button" href="mailto:materiel@universite.mg">Contacter le support →</a>
        </div>
        <div class="profile-mini">
            <span class="avatar"><?= e(strtoupper(substr(($currentUser['first_name'] ?? 'U'),0,1))) ?></span>
            <span class="profile-copy"><strong><?= e(($currentUser['first_name'] ?? 'Utilisateur').' '.($currentUser['last_name'] ?? '')) ?></strong><small><?= e($currentUser['role'] ?? 'Utilisateur') ?></small></span>
            <a class="more" href="/logout" title="Déconnexion">⋯</a>
        </div>
    </div>
</aside>
<div class="sidebar-overlay" data-sidebar-close></div>
