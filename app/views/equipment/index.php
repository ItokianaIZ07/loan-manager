<?php
require_once __DIR__ . '/../partials/helpers.php';

$currentUser = ui_user($currentUser ?? null);
$isAdmin = ui_is_admin($currentUser);   // seul l'administrateur peut créer (GET /equipments/create)
$isStaff = ui_is_staff($currentUser);

// Variables envoyées par EquipmentController::index() (cf. version de référence)
$search = trim((string) ($search ?? ''));
$selectedCategory = isset($selectedCategory) ? (int) $selectedCategory : null;
$onlyAvailable = $onlyAvailable ?? null;
$sortBy = (string) ($sortBy ?? 'id');
$sortDir = (string) ($sortDir ?? 'DESC');
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$total = (int) ($total ?? 0);
$equipments = $equipments ?? [];

$hasFilter = $search !== '' || $selectedCategory !== null || $onlyAvailable !== null;
$query = [
    'search'    => $search,
    'category'  => $selectedCategory,
    'available' => $onlyAvailable === null ? null : ($onlyAvailable ? '1' : '0'),
    'sort'      => $sortBy !== 'id' ? $sortBy : null,
    'dir'       => strtoupper($sortDir) !== 'DESC' ? $sortDir : null,
];
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Parc universitaire</p>
        <h1>Catalogue des équipements</h1>
        <p class="subtitle">Consultez le matériel et sa disponibilité avant de faire une demande.</p>
    </div>
    <?php if ($isAdmin): ?>
        <div class="page-actions">
            <a class="btn btn-primary" href="/equipments/create"><?= ui_icon('plus') ?> Nouvel équipement</a>
        </div>
    <?php endif; ?>
</header>

<form class="catalog-toolbar" method="get" action="/equipments" data-live-filter="#catalog-results" role="search">
    <input type="hidden" name="page" value="1">
    <label class="search-box">
        <?= ui_icon('search') ?>
        <input type="search" name="search" placeholder="Rechercher un équipement…" value="<?= e($search) ?>" aria-label="Rechercher">
    </label>

    <?php if (!empty($categories)): ?>
        <select class="select" name="category" aria-label="Catégorie">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $selectedCategory === (int) $c['id'] ? 'selected' : '' ?>><?= e((string) $c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>

    <select class="select" name="available" aria-label="Disponibilité">
        <option value="" <?= $onlyAvailable === null ? 'selected' : '' ?>>Tous les états</option>
        <option value="1" <?= $onlyAvailable === true ? 'selected' : '' ?>>Disponibles uniquement</option>
        <option value="0" <?= $onlyAvailable === false ? 'selected' : '' ?>>Indisponibles</option>
    </select>

    <select class="select" name="sort" aria-label="Trier par">
        <option value="id" <?= $sortBy === 'id' ? 'selected' : '' ?>>Plus récents</option>
        <option value="name" <?= $sortBy === 'name' ? 'selected' : '' ?>>Nom (A–Z)</option>
        <option value="available_quantity" <?= $sortBy === 'available_quantity' ? 'selected' : '' ?>>Disponibilité</option>
        <option value="purchase_price" <?= $sortBy === 'purchase_price' ? 'selected' : '' ?>>Prix d'achat</option>
        <option value="purchase_date" <?= $sortBy === 'purchase_date' ? 'selected' : '' ?>>Date d'achat</option>
    </select>

    <noscript><button class="btn btn-secondary" type="submit">Rechercher</button></noscript>
    <?php if ($hasFilter): ?><a class="catalog-reset" href="/equipments" data-reset>Réinitialiser</a><?php endif; ?>
</form>

<div id="catalog-results">
    <?php if (empty($equipments)): ?>
        <div class="card">
            <div class="empty-state">
                <div class="empty-icon"><?= ui_icon('search') ?></div>
                <h3>Aucun équipement trouvé</h3>
                <p>Essayez un autre mot-clé ou réinitialisez les filtres actifs.</p>
                <?php if ($hasFilter): ?><a class="btn btn-secondary" href="/equipments">Réinitialiser les filtres</a><?php endif; ?>
                <?php if ($isAdmin && !$hasFilter): ?><a class="btn btn-primary" href="/equipments/create"><?= ui_icon('plus') ?> Nouvel équipement</a><?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <section class="equipment-grid" aria-label="Résultats">
            <?php foreach ($equipments as $eq): ?>
                <?php
                $totalQty = max(1, (int) ($eq['total_quantity'] ?? 1));
                $availQty = max(0, (int) ($eq['available_quantity'] ?? 0));
                $ratio = (int) round(min(100, max(0, $availQty / $totalQty * 100)));
                if ($availQty === 0)                     { $state = 'is-empty'; $label = 'Indisponible'; }
                elseif ($availQty === 1 || $ratio <= 25) { $state = 'is-low';   $label = 'Stock limité'; }
                else                                     { $state = 'is-ok';    $label = 'Disponible'; }
                $archived = !empty($eq['archived_at']);
                $price = $eq['purchase_price'] ?? null;
                ?>
                <article class="equipment-card<?= $archived ? ' is-archived' : '' ?>">
                    <div class="equipment-visual">
                        <?php /* L'icône vient de la base (colonne icon), repli 📦 comme dans la version de référence */ ?>
                        <span class="equipment-icon" aria-hidden="true"><?= e((string) ($eq['icon'] ?? '📦')) ?></span>
                        <span class="stock-pill <?= $archived ? 'is-empty' : $state ?>"><?= $archived ? 'Archivé' : e($label) ?></span>
                    </div>
                    <div class="equipment-card-body">
                        <div class="equipment-meta">
                            <span class="category-tag"><?= e((string) ($eq['category_name'] ?? 'Non classé')) ?></span>
                            <?php if ($price !== null && $price !== ''): ?>
                                <span class="equipment-price"><?= e(ui_money($price)) ?></span>
                            <?php endif; ?>
                        </div>
                        <h2><a href="/equipments/<?= (int) $eq['id'] ?>"><?= e((string) $eq['name']) ?></a></h2>
                        <div class="stock-summary">
                            <span><strong><?= $availQty ?></strong> / <?= (int) ($eq['total_quantity'] ?? 0) ?> exemplaire(s) disponible(s)</span>
                            <span><?= $ratio ?>%</span>
                        </div>
                        <div class="stock-bar" aria-hidden="true"><div class="stock-bar-fill <?= $state ?>" style="width: <?= $ratio ?>%"></div></div>
                        <div class="equipment-card-footer">
                            <a class="row-link" href="/equipments/<?= (int) $eq['id'] ?>">Consulter le matériel <?= ui_icon('arrow-right', 'icon-sm') ?></a>
                            <?php if (!$isStaff && !$archived && $availQty > 0): ?>
                                <a class="btn btn-sm btn-secondary" href="/requests/create?equipment_id=<?= (int) $eq['id'] ?>">Demander</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
        <?= ui_pagination($page, $totalPages, $total, '/equipments', $query, 'équipement(s)') ?>
    <?php endif; ?>
</div>
