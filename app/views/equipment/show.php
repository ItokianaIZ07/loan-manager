<?php
$equipmentId = (int) ($equipment['id'] ?? 0);
$name = (string) ($equipment['name'] ?? 'Équipement');
$categoryName = (string) ($equipment['category_name'] ?? 'Non classé');
$icon = (string) ($equipment['icon'] ?? '📦');

$availQty = max(0, (int) ($equipment['available_quantity'] ?? 0));
$totalQty = max(0, (int) ($equipment['total_quantity'] ?? 0));
$isArchived = !empty($equipment['archived_at']);

$hasPrice = isset($equipment['purchase_price']) && $equipment['purchase_price'] !== null && $equipment['purchase_price'] !== '';
$formattedPrice = $hasPrice
    ? number_format((float) $equipment['purchase_price'], 2, ',', ' ') . ' Ar'
    : 'Non renseigné';

$purchaseDateRaw = (string) ($equipment['purchase_date'] ?? '');
$formattedDate = 'Non renseignée';
if ($purchaseDateRaw !== '') {
    $dt = \DateTimeImmutable::createFromFormat('Y-m-d', substr($purchaseDateRaw, 0, 10));
    $formattedDate = $dt ? $dt->format('d/m/Y') : $purchaseDateRaw;
}

$sessionUser = $_SESSION['user'] ?? [];
$currentRole = $currentUser['role_label'] ?? ($sessionUser['role_label'] ?? '');
$isActiveUser = (int) ($currentUser['is_active'] ?? ($sessionUser['is_active'] ?? 1)) === 1;
$isAdmin = $isActiveUser && strtolower(trim((string) $currentRole)) === 'admin';

if ($isArchived) {
    $statusClass = 'maintenance';
    $statusText = 'Archivé';
} elseif ($availQty > 0) {
    $statusClass = 'available';
    $statusText = $availQty . ' disponible(s)';
} else {
    $statusClass = 'rejected';
    $statusText = 'Indisponible';
}
?>

<section class="page-heading">
    <div>
        <p class="eyebrow">CATALOGUE / DÉTAIL</p>
        <h1><?= e($name) ?></h1>
        <p class="subtitle"><?= e($categoryName) ?></p>
    </div>

    <div class="page-heading-actions">
        <a class="btn btn-secondary" href="/equipments">← Retour au catalogue</a>

        <?php if ($isAdmin): ?>
            <a class="btn btn-secondary" href="/equipments/<?= $equipmentId ?>/edit">Modifier</a>
        <?php endif; ?>
    </div>
</section>

<section class="panel detail-panel">
    <div class="detail-icon" aria-hidden="true"><?= e($icon) ?></div>

    <div class="detail-content">
        <div class="detail-header-row">
            <span class="status <?= e($statusClass) ?>"><?= e($statusText) ?></span>
            <?php if ($totalQty > 0): ?>
                <span class="detail-stock-meta">
                    Stock total : <strong><?= $totalQty ?></strong> exemplaire(s)
                </span>
            <?php endif; ?>
        </div>

        <h2>Informations de l'équipement</h2>

        <dl class="detail-meta-grid">
            <div class="detail-meta-item">
                <dt>Catégorie</dt>
                <dd><?= e($categoryName) ?></dd>
            </div>

            <div class="detail-meta-item">
                <dt>Date d'achat</dt>
                <dd><?= e($formattedDate) ?></dd>
            </div>

            <div class="detail-meta-item">
                <dt>Prix d'achat</dt>
                <dd><?= e($formattedPrice) ?></dd>
            </div>

            <div class="detail-meta-item">
                <dt>État du dossier</dt>
                <dd><?= $isArchived ? 'Archivé le ' . e($equipment['archived_at']) : 'Actif au catalogue' ?></dd>
            </div>
        </dl>

        <?php if (!empty($equipment['description'])): ?>
            <h3>Description</h3>
            <p><?= e($equipment['description']) ?></p>
        <?php endif; ?>

        <div class="detail-actions">
            <?php if (!$isArchived && $availQty > 0): ?>
                <a class="btn btn-primary" href="/requests/create?equipment_id=<?= $equipmentId ?>">
                    Faire une demande
                </a>
            <?php else: ?>
                <button class="btn btn-secondary" type="button" disabled>
                    <?= $isArchived ? 'Matériel archivé' : 'Aucun exemplaire disponible' ?>
                </button>
            <?php endif; ?>

            <?php if ($isAdmin): ?>
                <?php if (!$isArchived): ?>
                    <form method="post" action="/equipments/<?= $equipmentId ?>/archive" class="inline-form">
                        <button class="btn btn-secondary" type="submit">Archiver</button>
                    </form>
                <?php else: ?>
                    <form method="post" action="/equipments/<?= $equipmentId ?>/restore" class="inline-form">
                        <button class="btn btn-secondary" type="submit">Restaurer</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>