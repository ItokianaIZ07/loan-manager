<section class="page-heading"><div><p class="eyebrow">RÉCEPTION</p><h1>Enregistrer un retour</h1><p class="subtitle">Contrôlez chaque exemplaire et indiquez son état à la réception.</p></div></section>
<section class="panel form-panel"><form method="post" action="/admin/returns">
<label class="field"><span>Emprunt concerné</span><select name="id_loan" required><option value="501">Emprunt #501 — Utilisateur démo</option></select></label>
<div class="section-label"><span>Exemplaires retournés</span></div>
<?php foreach ($loanItems as $item): ?><div class="return-line"><label><input type="checkbox" name="items[]" value="<?= (int)$item['id'] ?>" checked> <b><?= e($item['code']) ?></b> — <?= e($item['name']) ?></label><select name="condition[<?= (int)$item['id'] ?>]"><option>BON</option><option>NEUF</option><option>ENDOMMAGE</option><option>HORS_SERVICE</option></select></div><?php endforeach; ?>
<label class="field"><span>Observations générales</span><textarea name="general_notes" rows="3"></textarea></label>
<div class="form-actions"><a class="btn btn-secondary" href="/admin/returns">Annuler</a><button class="btn btn-primary">Enregistrer le retour</button></div>
</form></section>
