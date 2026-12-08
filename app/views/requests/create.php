<section class="page-heading">
    <div>
        <p class="eyebrow">NOUVELLE OPÉRATION</p>
        <h1>Demande de prêt</h1>
        <p class="subtitle">Une demande peut contenir plusieurs types d'équipements.</p>
    </div>
</section>
<section class="panel form-panel">
    <form action="/requests" method="post" id="request-form">
        <div class="form-grid">
            <label class="field"><span>Date souhaitée d'emprunt</span><input type="date" name="desired_borrow_date"
                    min="<?= e($minDate) ?>" required></label>
            <label class="field"><span>Date prévue de retour</span><input type="date" name="expected_return_date"
                    min="<?= e($minDate) ?>" required></label>
        </div>
        <?php if (empty($equipments)): ?>
            <p>Aucun équipement en bon état n'est actuellement disponible pour un emprunt.</p>
        <?php endif; ?>
        <label class="field"><span>Motif de la demande</span><textarea name="reason" rows="3" required
                placeholder="Expliquez l'utilisation prévue du matériel..."></textarea></label>
        <div class="section-label"><span>Équipements souhaités</span><small>Ajoutez une ligne par type
                d'équipement.</small></div>
        <div id="equipment-list">
            <div class="request-item-row">
                <select name="items[0][id_equipment]" required>
                    <?php $selectedEquipmentId = isset($_GET['equipment_id']) ? (int) $_GET['equipment_id'] : 0; ?>
                    <?php foreach ($equipments as $item): ?>
                        <option value="<?= (int) $item['id'] ?>" <?= ((int) $item['id'] === $selectedEquipmentId) ? 'selected' : '' ?>>
                            <?= e($item['name']) ?> — <?= (int) $item['available_quantity'] ?> disponible(s)
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="items[0][quantity]" min="1" value="1" required aria-label="Quantité">
                <button type="button" class="remove-line" aria-label="Supprimer" disabled>×</button>
            </div>
        </div>
        <button type="button" class="btn btn-secondary" id="add-equipment">＋ Ajouter un équipement</button>
        <div class="form-actions"><a class="btn btn-secondary" href="/requests">Annuler</a><button
                class="btn btn-primary" <?= empty($equipments) ? 'disabled' : '' ?>>Envoyer la demande →</button></div>
    </form>
    <template id="equipment-option-template"><?php foreach ($equipments as $item): ?>
            <option value="<?= (int) $item['id'] ?>"><?= e($item['name']) ?> — <?= (int) $item['available_quantity'] ?>
                disponible(s)</option><?php endforeach; ?>
    </template>
</section>