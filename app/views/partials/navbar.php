<header class="topbar">
    <div class="topbar-left">
        <button class="mobile-menu" type="button" data-sidebar-toggle aria-label="Ouvrir le menu">☰</button>
        <div class="breadcrumb"><span>UEMS</span><b>/</b><strong><?= e($pageHeading ?? 'Espace de travail') ?></strong></div>
    </div>
    <div class="topbar-actions">
        <span class="today"><?= date('d/m/Y') ?></span>
        <button class="icon-button notification-button" type="button" aria-label="Notifications">♧<i></i></button>
        <span class="top-avatar"><?= e(strtoupper(substr(($currentUser['first_name'] ?? 'U'),0,1))) ?></span>
    </div>
</header>
