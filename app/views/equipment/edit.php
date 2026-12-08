<section class="page-heading">
    <div>
        <p class="eyebrow">INVENTAIRE</p>
        <h1>Modifier l'équipement</h1>
    </div>
</section>
<section class="panel form-panel">
    <form method="post" action="/equipments/<?= (int) $equipment['id'] ?>/update">
        <label class="field"><span>Nom</span><input name="name" value="<?= e($equipment['name']) ?>" required></label>
        <label class="field">
            <span>Catégorie</span>
            <select name="id_category">
                <option value="">Aucune</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (int) ($equipment['id_category'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field"><span>Date d’achat</span><input type="date" name="purchase_date" value="<?= e(substr((string) ($equipment['purchase_date'] ?? ''), 0, 10)) ?>"></label>
        <label class="field"><span>Prix d’achat</span><input type="number" name="purchase_price" min="0" step="0.01" value="<?= e((string) ($equipment['purchase_price'] ?? '')) ?>"></label>
        <div class="form-actions"><a class="btn btn-secondary"
                href="/equipments/<?= (int) $equipment['id'] ?>">Annuler</a><button
                class="btn btn-primary">Enregistrer</button></div>
    </form>
</section>