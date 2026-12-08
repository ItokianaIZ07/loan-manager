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
$user = $currentUser ?? $sessionUser;
$isStaff = \app\services\Access::isStaff($user);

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

        <?php if ($isStaff): ?>
            <a class="btn btn-secondary" href="/equipments/<?= $equipmentId ?>/edit">Modifier</a>
        <?php endif; ?>
    </div>
</section>

<section class="panel detail-panel">
    <div class="detail-icon" aria-hidden="true"><?= e($icon) ?></div>

    <div class="detail-content">
        <div class="detail-header-row">
            <span class="status <?= e($statusClass) ?>"><?= e($statusText) ?></span>
            <span class="detail-stock-meta">
                Stock total : <strong><?= $totalQty ?></strong> exemplaire(s)
            </span>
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

            <?php if ($isStaff): ?>
                <?php if (!$isArchived): ?>
                    <form method="post" action="/equipments/<?= $equipmentId ?>/units" class="inline-form stock-add-form">
                        <label class="field">
                            <span>Ajouter des exemplaires</span>
                            <input type="number" name="quantity" min="1" max="1000" step="1" placeholder="+3" required>
                        </label>
                        <label class="field">
                            <span>État</span>
                            <select name="condition" required>
                                <option value="NEUF">NEUF</option>
                                <option value="BON">BON</option>
                            </select>
                        </label>
                        <button class="btn btn-primary" type="submit">Ajouter au stock</button>
                    </form>
                    <form method="post" action="/equipments/<?= $equipmentId ?>/stock" class="stock-add-form stock-adjust-form">
                        <label class="field">
                            <span>Total cible</span>
                            <input type="number" name="target_quantity" min="0" max="10000" step="1" value="<?= $totalQty ?>" required>
                        </label>
                        <label class="field">
                            <span>État des nouveaux exemplaires</span>
                            <select name="condition" required>
                                <option value="BON">BON</option>
                                <option value="NEUF">NEUF</option>
                            </select>
                        </label>
                        <button class="btn btn-secondary" type="submit">Corriger le total</button>
                        <small>Une réduction retire uniquement des exemplaires disponibles. Les exemplaires empruntés ne sont jamais supprimés.</small>
                    </form>
                    <a class="btn btn-secondary" href="/equipments/<?= $equipmentId ?>/units">Gérer les exemplaires</a>
                <?php endif; ?>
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