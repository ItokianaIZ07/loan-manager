<section class="page-heading">
    <div>
        <p class="eyebrow">INVENTAIRE</p>
        <h1>Modifier l'équipement</h1>
    </div>
</section>
<section class="panel form-panel">
    <form method="post" action="/equipments/<?= (int) $equipment['id'] ?>/edit">
        <label class="field"><span>Nom</span><input name="name" value="<?= e($equipment['name']) ?>" required></label>
        <label class="field"><span>Description</span><textarea name="description"
                rows="4"><?= e($equipment['description']) ?></textarea></label>
        <div class="form-actions"><a class="btn btn-secondary"
                href="/equipments/<?= (int) $equipment['id'] ?>">Annuler</a><button
                class="btn btn-primary">Enregistrer</button></div>
    </form>
</section>