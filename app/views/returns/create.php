<section class="page-heading">
    <div>
        <p class="eyebrow">RÉCEPTION</p>
        <h1>Enregistrer un retour</h1>
        <p class="subtitle">Contrôlez chaque exemplaire et indiquez son état à la réception.</p>
    </div>
</section>
<section class="panel form-panel">
    <?php if (empty($loans)): ?>
        <p>Aucun emprunt en attente de retour.</p>
        <div class="form-actions"><a class="btn btn-secondary" href="/returns">Retour à l'historique</a></div>
    <?php else: ?>
        <form method="post" action="/returns">
            <label class="field"><span>Emprunt concerné</span>
                <select name="id_loan" required onchange="window.location='/returns/create?loan='+this.value">
                    <?php foreach ($loans as $loan): ?>
                        <option value="<?= (int) $loan['id'] ?>" <?= (int) $loan['id'] === (int) $selectedLoanId ? 'selected' : '' ?>>
                            <?= e($loan['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="section-label"><span>Exemplaires retournés</span></div>
            <?php foreach ($loanItems as $item): ?>
                <div class="return-line">
                    <label><input type="checkbox" name="items[]" value="<?= (int) $item['id'] ?>" checked>
                        <b><?= e($item['code']) ?></b> — <?= e($item['name']) ?></label>
                    <select name="condition[<?= (int) $item['id'] ?>]">
                        <?php foreach ($conditions as $c): ?>
                            <option <?= $c === 'BON' ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
                    </select>
                    <input type="text" name="notes[<?= (int) $item['id'] ?>]" placeholder="Remarque (optionnel)">
                </div>
            <?php endforeach; ?>
            <label class="field"><span>Observations générales</span><textarea name="general_notes"
                    rows="3"></textarea></label>
            <div class="form-actions"><a class="btn btn-secondary" href="/returns">Annuler</a><button
                    class="btn btn-primary">Enregistrer le retour</button></div>
        </form>
    <?php endif; ?>
</section>