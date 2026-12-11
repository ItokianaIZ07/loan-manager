<?php
require_once __DIR__ . '/helpers.php';

$currentUser = ui_user($currentUser ?? null);
$isStaff = ui_is_staff($currentUser);

// Fil d'Ariane : même source que la version de référence.
$trail = $breadcrumbs ?? \app\services\NavigationTrail::getTrail();
$lastIndex = count($trail) - 1;
?>
<header class="topbar">
    <div class="topbar-left">
        <button class="mobile-menu" type="button" data-sidebar-toggle aria-label="Ouvrir le menu"><?= ui_icon('menu') ?></button>
        <nav class="breadcrumb" aria-label="Fil d'Ariane">
            <a href="/dashboard">UEMS</a>
            <?php foreach ($trail as $index => $crumb): ?>
                <span class="sep">/</span>
                <?php if ($index === $lastIndex || empty($crumb['url'])): ?>
                    <strong aria-current="page"><?= e((string) $crumb['label']) ?></strong>
                <?php else: ?>
                    <a href="<?= e((string) $crumb['url']) ?>"><?= e((string) $crumb['label']) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="topbar-right">
        <?php if (!$isStaff): ?>
            <a class="btn btn-primary btn-sm" href="/requests/create"><?= ui_icon('plus', 'icon-sm') ?> Nouvelle demande</a>
        <?php endif; ?>
        <span class="today"><?= date('d/m/Y') ?></span>

        <div class="dropdown" data-dropdown>
            <button class="user-trigger" type="button" data-dropdown-toggle aria-haspopup="true" aria-expanded="false">
                <span class="avatar avatar-sm"><?= e(ui_initials($currentUser)) ?></span>
                <span class="name"><?= e((string) ($currentUser['first_name'] ?? 'Utilisateur')) ?><small><?= e(ui_role_label($currentUser['role_label'] ?? null)) ?></small></span>
                <?= ui_icon('chevron-down', 'icon-sm') ?>
            </button>
            <div class="dropdown-menu" role="menu">
                <div class="dropdown-head">
                    <strong><?= e(ui_full_name($currentUser) ?: 'Utilisateur') ?></strong>
                    <small><?= e((string) ($currentUser['email'] ?? '')) ?></small>
                </div>
                <a class="dropdown-item" href="/profile" role="menuitem"><?= ui_icon('users') ?> Mon profil</a>
                <form action="/logout" method="post">
                    <button class="dropdown-item danger" type="submit" role="menuitem"><?= ui_icon('logout') ?> Se déconnecter</button>
                </form>
            </div>
        </div>
    </div>
</header>
