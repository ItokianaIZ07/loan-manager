<?php
require_once __DIR__ . '/../partials/helpers.php';

$currentUser = ui_user($currentUser ?? null);
$isStaff = ui_is_staff($currentUser);
$isAdmin = ui_is_admin($currentUser);

// Champs lus dans $equipment : exactement ceux de la version de référence.
$equipmentId = (int) ($equipment['id'] ?? 0);
$name = (string) ($equipment['name'] ?? 'Équipement');
$categoryName = (string) ($equipment['category_name'] ?? 'Non classé');
$icon = (string) ($equipment['icon'] ?? '📦');
$availQty = max(0, (int) ($equipment['available_quantity'] ?? 0));
$totalQty = max(0, (int) ($equipment['total_quantity'] ?? 0));
$archived = !empty($equipment['archived_at']);
$stockForms = $stockForms ?? [];
$unitsForm = $stockForms['units'] ?? ['data' => [], 'errors' => []];
$stockForm = $stockForms['stock'] ?? ['data' => [], 'errors' => []];

$ratio = $totalQty > 0 ? (int) round($availQty / $totalQty * 100) : 0;
$state = $availQty === 0 ? 'empty' : ($availQty === 1 || $ratio <= 25 ? 'low' : 'ok');
?>
<header class="page-header">
    <div class="detail-hero">
        <div class="detail-icon" aria-hidden="true"><?= e($icon) ?></div>
        <div>
            <p class="eyebrow"><?= e($categoryName) ?></p>
            <h1><?= e($name) ?></h1>
            <p class="subtitle">
                <?php if ($archived): ?>
                    <?= ui_badge('RETIRE', 'Archivé', 'neutral') ?>
                <?php elseif ($availQty > 0): ?>
                    <?= ui_badge('DISPONIBLE', $availQty . ' disponible(s) sur ' . $totalQty) ?>
                <?php else: ?>
                    <?= ui_badge('EMPRUNTE', 'Aucun exemplaire disponible', 'danger') ?>
                <?php endif; ?>
            </p>
        </div>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="/equipments"><?= ui_icon('arrow-left') ?> Catalogue</a>
        <?php if ($isStaff): ?>
            <a class="btn btn-secondary" href="/equipments/<?= $equipmentId ?>/edit"><?= ui_icon('edit') ?> Modifier</a>
            <?php if ($archived): ?>
                <form method="post" action="/equipments/<?= $equipmentId ?>/restore"><button class="btn btn-outline-success" type="submit">Restaurer</button></form>
                <?php if ($isAdmin): ?>
                    <form method="post" action="/equipments/<?= $equipmentId ?>/delete-permanently" data-confirm="Cette suppression est définitive. Elle sera refusée si des exemplaires ou un historique de demande ou de prêt sont encore liés." data-confirm-title="Supprimer définitivement « <?= e($name) ?> » ?" data-confirm-button="Supprimer définitivement" data-confirm-tone="danger">
                        <button class="btn btn-outline-danger" type="submit"><?= ui_icon('x') ?> Supprimer définitivement</button>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <form method="post" action="/equipments/<?= $equipmentId ?>/archive" data-confirm="Cet équipement n'apparaîtra plus dans le catalogue. Vous pourrez le restaurer à tout moment." data-confirm-title="Archiver « <?= e($name) ?> » ?" data-confirm-button="Archiver" data-confirm-tone="danger">
                    <button class="btn btn-outline-danger" type="submit"><?= ui_icon('archive') ?> Archiver</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</header>

<div class="grid grid-main">
    <div>
        <section class="card">
            <div class="card-header"><h2>Informations de l'équipement</h2></div>
            <div class="card-body">
                <dl class="kv">
                    <div class="kv-row"><dt>Catégorie</dt><dd><?= e($categoryName) ?></dd></div>
                    <div class="kv-row"><dt>Date d'achat</dt><dd><?= e(trim((string) ($equipment['purchase_date'] ?? '')) === '' ? 'Non renseignée' : ui_date($equipment['purchase_date'])) ?></dd></div>
                    <div class="kv-row"><dt>Prix d'achat</dt><dd><?= e(ui_money($equipment['purchase_price'] ?? null)) ?></dd></div>
                    <div class="kv-row"><dt>Exemplaires</dt><dd><?= $totalQty ?> au parc, dont <?= $availQty ?> disponible(s)</dd></div>
                    <div class="kv-row"><dt>État du dossier</dt><dd><?= $archived ? 'Archivé le ' . e(ui_date($equipment['archived_at'])) : 'Actif au catalogue' ?></dd></div>
                </dl>
                <?php if (!empty($equipment['description'])): ?>
                    <h3 class="mt-2">Description</h3>
                    <p><?= e((string) $equipment['description']) ?></p>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($isStaff && !$archived): ?>
            <section class="card last">
                <div class="card-header">
                    <div><h2>Gestion du stock</h2><p>Ajoutez des exemplaires ou corrigez le total.</p></div>
                    <a class="text-button" href="/equipments/<?= $equipmentId ?>/units">Gérer les exemplaires →</a>
                </div>
                <div class="card-body">
                    <form class="inline-actions" method="post" action="/equipments/<?= $equipmentId ?>/units" data-disable-on-submit>
                        <?php if (isset($unitsForm['errors']['form'])): ?><p class="field-error" role="alert"><?= e((string) $unitsForm['errors']['form']) ?></p><?php endif; ?>
                        <div class="field">
                            <label for="units-quantity">Ajouter des exemplaires</label>
                            <input class="input" id="units-quantity" type="number" name="quantity" min="1" max="1000" step="1" placeholder="+3" value="<?= e((string) ($unitsForm['data']['quantity'] ?? '')) ?>" required aria-invalid="<?= isset($unitsForm['errors']['quantity']) ? 'true' : 'false' ?>" <?= isset($unitsForm['errors']['quantity']) ? 'aria-describedby="units-quantity-error"' : '' ?>>
                            <?php if (isset($unitsForm['errors']['quantity'])): ?><p class="field-error" id="units-quantity-error"><?= e((string) $unitsForm['errors']['quantity']) ?></p><?php endif; ?>
                        </div>
                        <div class="field">
                            <label for="units-condition">État</label>
                            <select class="select" id="units-condition" name="condition" required aria-invalid="<?= isset($unitsForm['errors']['condition']) ? 'true' : 'false' ?>" <?= isset($unitsForm['errors']['condition']) ? 'aria-describedby="units-condition-error"' : '' ?>>
                                <option value="NEUF" <?= ($unitsForm['data']['condition'] ?? 'NEUF') === 'NEUF' ? 'selected' : '' ?>>Neuf</option>
                                <option value="BON" <?= ($unitsForm['data']['condition'] ?? 'NEUF') === 'BON' ? 'selected' : '' ?>>Bon état</option>
                            </select>
                            <?php if (isset($unitsForm['errors']['condition'])): ?><p class="field-error" id="units-condition-error"><?= e((string) $unitsForm['errors']['condition']) ?></p><?php endif; ?>
                        </div>
                        <button class="btn btn-primary" type="submit" data-loading-label="Ajout…"><?= ui_icon('plus') ?> Ajouter au stock</button>
                    </form>
                </div>
                <div class="card-footer">
                    <form class="inline-actions" method="post" action="/equipments/<?= $equipmentId ?>/stock" data-disable-on-submit>
                        <?php if (isset($stockForm['errors']['form'])): ?><p class="field-error" role="alert"><?= e((string) $stockForm['errors']['form']) ?></p><?php endif; ?>
                        <div class="field">
                            <label for="stock-target">Total cible</label>
                            <input class="input" id="stock-target" type="number" name="target_quantity" min="0" max="10000" step="1" value="<?= e((string) ($stockForm['data']['target_quantity'] ?? $totalQty)) ?>" required aria-invalid="<?= isset($stockForm['errors']['target_quantity']) ? 'true' : 'false' ?>" <?= isset($stockForm['errors']['target_quantity']) ? 'aria-describedby="stock-target-error"' : '' ?>>
                            <?php if (isset($stockForm['errors']['target_quantity'])): ?><p class="field-error" id="stock-target-error"><?= e((string) $stockForm['errors']['target_quantity']) ?></p><?php endif; ?>
                        </div>
                        <div class="field">
                            <label for="stock-condition">État des nouveaux exemplaires</label>
                            <select class="select" id="stock-condition" name="condition" required aria-invalid="<?= isset($stockForm['errors']['condition']) ? 'true' : 'false' ?>" <?= isset($stockForm['errors']['condition']) ? 'aria-describedby="stock-condition-error"' : '' ?>>
                                <option value="BON" <?= ($stockForm['data']['condition'] ?? 'BON') === 'BON' ? 'selected' : '' ?>>Bon état</option>
                                <option value="NEUF" <?= ($stockForm['data']['condition'] ?? 'BON') === 'NEUF' ? 'selected' : '' ?>>Neuf</option>
                            </select>
                            <?php if (isset($stockForm['errors']['condition'])): ?><p class="field-error" id="stock-condition-error"><?= e((string) $stockForm['errors']['condition']) ?></p><?php endif; ?>
                        </div>
                        <button class="btn btn-secondary" type="submit" data-loading-label="Ajustement…">Corriger le total</button>
                    </form>
                    <p class="text-sm text-muted mt-1">Une réduction retire uniquement des exemplaires disponibles. Les exemplaires empruntés ne sont jamais supprimés.</p>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <aside>
        <section class="card">
            <div class="card-header"><h2>Disponibilité</h2></div>
            <div class="card-body">
                <div class="stat-value"><?= $availQty ?><span class="text-muted" style="font-size:16px;font-weight:600"> / <?= $totalQty ?></span></div>
                <div class="progress <?= $state ?> mt-1"><span style="width: <?= $ratio ?>%"></span></div>
            </div>
            <div class="card-footer">
                <?php if (!$archived && $availQty > 0): ?>
                    <a class="btn btn-primary btn-block" href="/requests/create?equipment_id=<?= $equipmentId ?>"><?= ui_icon('clipboard') ?> Faire une demande</a>
                <?php else: ?>
                    <button class="btn btn-secondary btn-block" type="button" disabled><?= $archived ? 'Matériel archivé' : 'Aucun exemplaire disponible' ?></button>
                <?php endif; ?>
            </div>
        </section>
        <div class="callout"><?= ui_icon('info') ?><span>Les demandes sont examinées par l'administrateur. Vous serez informé de la décision dans « Mes demandes ».</span></div>
    </aside>
</div>
