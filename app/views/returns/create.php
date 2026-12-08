<section class="page-heading">
    <div><p class="eyebrow">RÉCEPTION</p><h1>Enregistrer un retour</h1><p class="subtitle">Contrôlez chaque exemplaire et indiquez son état à la réception. Un retour partiel est possible.</p></div>
    <a class="btn btn-secondary" href="/admin/returns">← Historique des retours</a>
</section>
<?php foreach ($loans as $loan): ?>
    <section class="panel form-panel">
        <form method="post" action="/admin/returns">
            <input type="hidden" name="id_loan" value="<?= (int) $loan['id'] ?>">
            <div class="section-label">
                <span>Emprunt #<?= (int) $loan['id'] ?> — <?= e($loan['borrower']) ?></span>
                <small>Retour prévu le <?= e(date('d/m/Y', strtotime($loan['due_at']))) ?></small>
            </div>
            <?php foreach ($loan['items'] as $item): ?>
                <div class="return-line">
                    <label>
                        <input type="checkbox" name="items[]" value="<?= (int) $item['id'] ?>" checked>
                        <b>Exemplaire #<?= (int) $item['id_equipment_unit'] ?></b> — <?= e($item['equipment_name']) ?>
                    </label>
                    <select name="condition[<?= (int) $item['id'] ?>]" required>
                        <option value="BON">BON</option>
                        <option value="NEUF">NEUF</option>
                        <option value="ENDOMMAGE">ENDOMMAGÉ</option>
                        <option value="HORS_SERVICE">HORS SERVICE</option>
                    </select>
                    <input type="text" name="notes[<?= (int) $item['id'] ?>]" maxlength="1000" placeholder="Observation (facultatif)">
                </div>
            <?php endforeach; ?>
            <label class="field"><span>Observations générales</span><textarea name="general_notes" rows="3" maxlength="2000"></textarea></label>
            <div class="form-actions"><button class="btn btn-primary">Enregistrer les exemplaires sélectionnés</button></div>
        </form>
    </section>
<?php endforeach; ?>
<?php if (empty($loans)): ?>
    <section class="panel"><p>Aucun exemplaire n'est actuellement en attente de retour.</p></section>
<?php endif; ?>
