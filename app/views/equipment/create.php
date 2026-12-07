<section class="page-heading"><div><p class="eyebrow">INVENTAIRE</p><h1>Ajouter un équipement</h1><p class="subtitle">Créez une fiche de modèle, puis enregistrez ses exemplaires physiques.</p></div></section>
<section class="panel form-panel"><form method="post" action="/admin/equipments">
    <div class="form-grid">
        <label class="field"><span>Nom de l'équipement</span><input name="name" required placeholder="Ex. Ordinateur HP ProBook"></label>
        <label class="field"><span>Catégorie</span><select name="id_category"><option value="">Choisir une catégorie</option><option>Informatique</option><option>Audiovisuel</option><option>Sonorisation</option></select></label>
        <label class="field"><span>Date d'achat</span><input type="date" name="purchase_date"></label>
        <label class="field"><span>Prix d'achat</span><input type="number" min="0" step="0.01" name="purchase_price"></label>
    </div>
    <label class="field"><span>Description</span><textarea name="description" rows="4" placeholder="Caractéristiques et informations utiles..."></textarea></label>
    <div class="form-actions"><a class="btn btn-secondary" href="/admin/dashboard">Annuler</a><button class="btn btn-primary">Enregistrer l'équipement</button></div>
</form></section>
