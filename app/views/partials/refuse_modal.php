<?php require_once __DIR__ . '/helpers.php'; ?>
<?php /* Le JS (data-modal-open + data-action) fixe l'URL /requests/{id}/decision avant l'ouverture. */ ?>
<dialog class="modal" id="refuse-modal" aria-labelledby="refuse-title" <?= !empty($rejectionError) ? 'data-open' : '' ?>>
    <form method="post" action="" data-disable-on-submit>
        <div class="modal-header">
            <span class="modal-icon danger"><?= ui_icon('x', 'icon-lg') ?></span>
            <div>
                <h3 id="refuse-title">Refuser <span data-fill="ref"></span></h3>
                <p>Le motif sera communiqué au demandeur.</p>
            </div>
        </div>
        <div class="modal-body">
            <div class="field" style="margin-bottom:0">
                <label for="refuse-reason">Motif du refus <span class="req">*</span></label>
                <textarea id="refuse-reason" name="rejection_reason" rows="3" maxlength="1000" required placeholder="Ex. Matériel indisponible sur la période demandée." aria-invalid="<?= !empty($rejectionError) ? 'true' : 'false' ?>" <?= !empty($rejectionError) ? 'aria-describedby="refuse-reason-error"' : '' ?>><?= e((string) ($rejectionReason ?? '')) ?></textarea>
                <?php if (!empty($rejectionError)): ?><p class="field-error" id="refuse-reason-error"><?= e((string) $rejectionError) ?></p><?php endif; ?>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-modal-close>Annuler</button>
            <button type="submit" class="btn btn-danger" name="decision" value="REFUSER">Refuser la demande</button>
        </div>
    </form>
</dialog>
