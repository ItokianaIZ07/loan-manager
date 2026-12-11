<?php
require_once __DIR__ . '/../partials/helpers.php';

// ReturnController::create() envoie : $loans (id, label), $selectedLoanId, $loanItems (id, code, name), $conditions.
$loans = $loans ?? [];
$loanItems = $loanItems ?? [];
$conditions = $conditions ?? [];
$selectedLoanId = (int) ($selectedLoanId ?? 0);
$formData = $formData ?? [];
$errors = $errors ?? [];
$selectedItems = array_map('intval', $formData['items'] ?? []);
$selectedConditions = $formData['condition'] ?? [];
$itemNotes = $formData['notes'] ?? [];
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Réception</p>
        <h1>Enregistrer un retour</h1>
        <p class="subtitle">Contrôlez chaque exemplaire et indiquez son état à la réception.</p>
    </div>
    <div class="page-actions"><a class="btn btn-secondary" href="/returns"><?= ui_icon('arrow-left') ?> Historique</a></div>
</header>

<?php if (empty($loans)): ?>
    <section class="card">
        <div class="empty-state"><div class="empty-icon"><?= ui_icon('check-circle') ?></div><h3>Aucun retour en attente</h3><p>Aucun emprunt en attente de retour.</p><a class="btn btn-secondary" href="/returns">Retour à l'historique</a></div>
    </section>
<?php else: ?>
    <?php /* Changer d'emprunt recharge la page (GET /returns/create?loan=ID), sans JavaScript inline. */ ?>
    <form method="get" action="/returns/create">
        <section class="card">
            <div class="card-body">
                <div class="field" style="margin-bottom:0">
                    <label for="loan">Emprunt concerné</label>
                    <select id="loan" name="loan" data-autosubmit>
                        <?php foreach ($loans as $loan): ?>
                            <option value="<?= (int) $loan['id'] ?>" <?= (int) $loan['id'] === $selectedLoanId ? 'selected' : '' ?>><?= e((string) $loan['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['id_loan'])): ?><p class="field-error"><?= e((string) $errors['id_loan']) ?></p><?php endif; ?>
                    <noscript><button class="btn btn-sm btn-secondary mt-1" type="submit">Afficher cet emprunt</button></noscript>
                </div>
            </div>
        </section>
    </form>

    <form method="post" action="/returns" data-return-form data-disable-on-submit data-confirm="Les exemplaires cochés seront remis en stock selon l'état indiqué." data-confirm-title="Enregistrer ce retour ?" data-confirm-button="Enregistrer le retour">
        <input type="hidden" name="id_loan" value="<?= $selectedLoanId ?>">

        <section class="card">
            <div class="card-header">
                <div><h2>Exemplaires retournés</h2><p><span data-return-count><?= count($loanItems) ?></span> sélectionné(s)</p></div>
                <label class="check"><input type="checkbox" data-check-all checked> Tout sélectionner</label>
            </div>
            <?php if (isset($errors['items'])): ?><div class="card-body"><p class="field-error"><?= e((string) $errors['items']) ?></p></div><?php endif; ?>
            <?php if (empty($loanItems)): ?>
                <div class="card-body text-muted text-center">Aucun exemplaire en attente de retour pour cet emprunt.</div>
            <?php endif; ?>
            <?php foreach ($loanItems as $item): ?>
                <div class="return-line">
                    <label class="name">
                        <input type="checkbox" name="items[]" value="<?= (int) $item['id'] ?>" <?= $formData === [] || in_array((int) $item['id'], $selectedItems, true) ? 'checked' : '' ?>>
                        <span><strong><?= e((string) $item['name']) ?></strong><small class="mono"><?= e((string) $item['code']) ?></small></span>
                    </label>
                    <select name="condition[<?= (int) $item['id'] ?>]" aria-label="État constaté">
                        <?php foreach ($conditions as $c): ?>
                            <option value="<?= e((string) $c) ?>" <?= ($selectedConditions[(string) $item['id']] ?? 'BON') === $c ? 'selected' : '' ?>><?= e(ui_status_label((string) $c)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['condition:' . $item['id']])): ?><p class="field-error"><?= e((string) $errors['condition:' . $item['id']]) ?></p><?php endif; ?>
                    <input type="text" name="notes[<?= (int) $item['id'] ?>]" maxlength="1000" value="<?= e((string) ($itemNotes[(string) $item['id']] ?? '')) ?>" placeholder="Remarque (optionnel)" aria-label="Remarque">
                    <?php if (isset($errors['notes:' . $item['id']])): ?><p class="field-error"><?= e((string) $errors['notes:' . $item['id']]) ?></p><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="card">
            <div class="card-body">
                <div class="field" style="margin-bottom:0">
                    <label for="general_notes">Observations générales</label>
                    <textarea id="general_notes" name="general_notes" rows="3" maxlength="2000" placeholder="Retour en retard, accessoires manquants…"><?= e((string) ($formData['general_notes'] ?? '')) ?></textarea>
                    <?php if (isset($errors['general_notes'])): ?><p class="field-error"><?= e((string) $errors['general_notes']) ?></p><?php endif; ?>
                </div>
            </div>
            <div class="card-footer form-actions" style="margin:0">
                <a class="btn btn-secondary" href="/returns">Annuler</a>
                <button class="btn btn-primary" type="submit" data-loading-label="Enregistrement en cours…" <?= empty($loanItems) ? 'disabled' : '' ?>><?= ui_icon('check') ?> Enregistrer le retour</button>
            </div>
        </section>
    </form>
<?php endif; ?>
