<?php
require_once __DIR__ . '/../partials/helpers.php';

/**
 * Formulaire partagé création / modification.
 * - création : POST /equipments/create  (route réelle ; /equipments n'accepte pas le POST)
 * - modification : POST /equipments/{id}/update
 * Variables : $mode ('create'|'edit'), $categories, $equipment (édition).
 */
$isEdit = ($mode ?? 'create') === 'edit';
$eq = $equipment ?? [];
$categories = $categories ?? [];
$action = $isEdit ? '/equipments/' . (int) $eq['id'] . '/update' : '/equipments/create';
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Inventaire</p>
        <h1><?= $isEdit ? "Modifier l'équipement" : 'Ajouter un équipement' ?></h1>
        <p class="subtitle"><?= $isEdit ? 'Mettez à jour les informations du modèle.' : 'Créez la fiche du modèle, puis enregistrez ses exemplaires physiques.' ?></p>
    </div>
</header>

<form class="card form-card" method="post" action="<?= e($action) ?>">
    <div class="card-body">
        <p class="form-section">Informations générales</p>
        <div class="form-grid">
            <div class="field span-2">
                <label for="name">Nom de l'équipement <span class="req">*</span></label>
                <input id="name" name="name" value="<?= e((string) ($eq['name'] ?? '')) ?>" placeholder="Ex. Ordinateur HP ProBook" required autofocus>
            </div>
            <div class="field">
                <label for="id_category">Catégorie</label>
                <select id="id_category" name="id_category">
                    <option value=""><?= $isEdit ? 'Aucune' : 'Choisir une catégorie' ?></option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (int) ($eq['id_category'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e((string) $c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="purchase_date">Date d'achat</label>
                <input id="purchase_date" type="date" name="purchase_date" value="<?= e(substr((string) ($eq['purchase_date'] ?? ''), 0, 10)) ?>">
            </div>
            <div class="field">
                <label for="purchase_price">Prix d'achat (Ar)</label>
                <input id="purchase_price" type="number" name="purchase_price" min="0" step="0.01" value="<?= e((string) ($eq['purchase_price'] ?? '')) ?>">
            </div>
        </div>
        <?php if (!$isEdit): ?>
            <p class="field-hint mt-2">Les exemplaires physiques s'ajoutent ensuite depuis la fiche de l'équipement (« Ajouter au stock »).</p>
        <?php endif; ?>
    </div>
    <div class="card-footer form-actions" style="margin:0;border-top:1px solid var(--line)">
        <a class="btn btn-secondary" href="<?= $isEdit ? '/equipments/' . (int) $eq['id'] : '/equipments' ?>">Annuler</a>
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Enregistrer les modifications' : "Enregistrer l'équipement" ?></button>
    </div>
</form>
