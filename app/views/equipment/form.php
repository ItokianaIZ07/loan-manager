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
$oldInput = $oldInput ?? [];
$errors = $errors ?? [];
$value = static fn(string $key, $fallback = ''): string => e((string) ($oldInput[$key] ?? $fallback));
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

<form class="card form-card" method="post" action="<?= e($action) ?>" data-disable-on-submit>
    <div class="card-body">
        <?php if (isset($errors['form'])): ?><p class="field-error" role="alert"><?= e((string) $errors['form']) ?></p><?php endif; ?>
        <p class="form-section">Informations générales</p>
        <div class="form-grid">
            <div class="field span-2">
                <label for="name">Nom de l'équipement <span class="req">*</span></label>
                <input id="name" name="name" maxlength="200" value="<?= $value('name', $eq['name'] ?? '') ?>" placeholder="Ex. Ordinateur HP ProBook" required autofocus aria-invalid="<?= isset($errors['name']) ? 'true' : 'false' ?>" <?= isset($errors['name']) ? 'aria-describedby="name-error"' : '' ?>>
                <?php if (isset($errors['name'])): ?><p class="field-error" id="name-error"><?= e((string) $errors['name']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="id_category">Catégorie</label>
                <select id="id_category" name="id_category" aria-invalid="<?= isset($errors['id_category']) ? 'true' : 'false' ?>" <?= isset($errors['id_category']) ? 'aria-describedby="category-error"' : '' ?>>
                    <option value=""><?= $isEdit ? 'Aucune' : 'Choisir une catégorie' ?></option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (string) ($oldInput['id_category'] ?? ($eq['id_category'] ?? '')) === (string) $c['id'] ? 'selected' : '' ?>><?= e((string) $c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['id_category'])): ?><p class="field-error" id="category-error"><?= e((string) $errors['id_category']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="purchase_date">Date d'achat</label>
                <input id="purchase_date" type="date" name="purchase_date" value="<?= $value('purchase_date', substr((string) ($eq['purchase_date'] ?? ''), 0, 10)) ?>" aria-invalid="<?= isset($errors['purchase_date']) ? 'true' : 'false' ?>" <?= isset($errors['purchase_date']) ? 'aria-describedby="purchase-date-error"' : '' ?>>
                <?php if (isset($errors['purchase_date'])): ?><p class="field-error" id="purchase-date-error"><?= e((string) $errors['purchase_date']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="purchase_price">Prix d'achat (Ar)</label>
                <input id="purchase_price" type="number" name="purchase_price" min="0" step="0.01" value="<?= $value('purchase_price', $eq['purchase_price'] ?? '') ?>" aria-invalid="<?= isset($errors['purchase_price']) ? 'true' : 'false' ?>" <?= isset($errors['purchase_price']) ? 'aria-describedby="purchase-price-error"' : '' ?>>
                <?php if (isset($errors['purchase_price'])): ?><p class="field-error" id="purchase-price-error"><?= e((string) $errors['purchase_price']) ?></p><?php endif; ?>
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
