<?php
$trail = $breadcrumbs ?? \app\services\NavigationTrail::getTrail();
$lastIndex = count($trail) - 1;
?>

<header class="topbar">
    <div class="topbar-left">
        <button class="mobile-menu" type="button" data-sidebar-toggle aria-label="Ouvrir le menu">☰</button>
        <div class="breadcrumb">
            <span>UEMS</span>
            <?php foreach ($trail as $index => $crumb): ?>
                <?php if ($index > 0): ?>
                    <b aria-hidden="true">/</b>
                <?php endif; ?>

                <?php if ($index === $lastIndex): ?>
                    <strong aria-current="page"><?= e($crumb['label']) ?></strong>
                <?php else: ?>
                    <a href="<?= e($crumb['url']) ?>"><?= e($crumb['label']) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
            <!-- <strong><?= e($pageHeading ?? 'Espace de travail') ?></strong> -->
        </div>
    </div>
    <div class="topbar-actions">
        <span class="today"><?= date('d/m/Y') ?></span>
        <button class="icon-button notification-button" type="button" aria-label="Notifications">♧<i></i></button>
        <span class="top-avatar"><?= e(strtoupper(substr(($currentUser['first_name'] ?? 'U'), 0, 1))) ?></span>
    </div>
</header>