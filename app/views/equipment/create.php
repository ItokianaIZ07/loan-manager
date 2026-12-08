<section class="page-heading">
    <div>
        <p class="eyebrow">INVENTAIRE</p>
        <h1>Ajouter un équipement</h1>
        <p class="subtitle">Créez une fiche de modèle, puis enregistrez ses exemplaires physiques.</p>
    </div>
</section>
<section class="panel form-panel">
    <form method="post" action="/equipments/create">
        <div class="form-grid">
            <label class="field"><span>Nom de l'équipement</span><input name="name" required
                    placeholder="Ex. Ordinateur HP ProBook"></label>
            <label class="field"><span>Catégorie</span><select name="id_category">
                    <option value="">Choisir une catégorie</option>
                    <?php  foreach($categories as $c) { ?>
                        <?php $catId = (int) $c['id']; ?>
                        <option value="<?= $catId ?>"><?= e($c['name']) ?></option>
                    <?php } ?>
                </select></label>
            <label class="field"><span>Date d'achat</span><input type="date" name="purchase_date"></label>
            <label class="field"><span>Prix d'achat</span><input type="number" min="0" step="0.01"
                    name="purchase_price"></label>
        </div>
        <div class="form-actions"><a class="btn btn-secondary" href="/equipments">Annuler</a><button
                class="btn btn-primary">Enregistrer l'équipement</button></div>
    </form>
</section>