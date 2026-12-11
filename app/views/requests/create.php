<?php
require_once __DIR__ . '/../partials/helpers.php';

// Variables de RequestController::create() : $equipments (id, name, available_quantity) et $minDate.
$equipments = $equipments ?? [];
$minDate = (string) ($minDate ?? date('Y-m-d'));
// Pré-sélection depuis la fiche équipement : /requests/create?equipment_id=ID
$selectedEquipmentId = isset($_GET['equipment_id']) ? (int) $_GET['equipment_id'] : 0;
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Nouvelle demande</p>
        <h1>Demander du matériel</h1>
        <p class="subtitle">Une demande peut contenir plusieurs types d'équipements.</p>
    </div>
</header>

<?php if (empty($equipments)): ?>
    <div class="alert alert-warning"><?= ui_icon('alert') ?><div class="alert-body">Aucun équipement en bon état n'est actuellement disponible pour un emprunt.</div></div>
<?php endif; ?>

<form method="post" action="/requests" id="request-form">
    <div class="grid grid-main">
        <div>
            <section class="card">
                <div class="card-header"><div><h2>1. Période d'emprunt</h2><p>Le retour doit avoir lieu après la date d'emprunt.</p></div></div>
                <div class="card-body">
                    <div class="form-grid">
                        <div class="field">
                            <label for="desired_borrow_date">Date souhaitée d'emprunt <span class="req">*</span></label>
                            <input id="desired_borrow_date" type="date" name="desired_borrow_date" min="<?= e($minDate) ?>" value="<?= e($minDate) ?>" required data-date-from>
                        </div>
                        <div class="field">
                            <label for="expected_return_date">Date prévue de retour <span class="req">*</span></label>
                            <input id="expected_return_date" type="date" name="expected_return_date" min="<?= e($minDate) ?>" required data-date-to>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-header"><div><h2>2. Matériel demandé</h2><p>Ajoutez une ligne par type d'équipement.</p></div></div>
                <div class="card-body">
                    <template id="equipment-option-template">
                        <?php foreach ($equipments as $eq): ?>
                            <option value="<?= (int) $eq['id'] ?>" data-available="<?= (int) $eq['available_quantity'] ?>"><?= e((string) $eq['name']) ?> — <?= (int) $eq['available_quantity'] ?> disponible(s)</option>
                        <?php endforeach; ?>
                    </template>
                    <div id="equipment-list">
                        <div class="request-item-row">
                            <select name="items[0][id_equipment]" required aria-label="Équipement">
                                <?php foreach ($equipments as $eq): ?>
                                    <option value="<?= (int) $eq['id'] ?>" data-available="<?= (int) $eq['available_quantity'] ?>" <?= (int) $eq['id'] === $selectedEquipmentId ? 'selected' : '' ?>><?= e((string) $eq['name']) ?> — <?= (int) $eq['available_quantity'] ?> disponible(s)</option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" name="items[0][quantity]" min="1" value="1" required aria-label="Quantité">
                            <button type="button" class="remove-line" aria-label="Supprimer cette ligne"><?= ui_icon('x') ?></button>
                            <div class="line-hint"></div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-secondary btn-sm" id="add-equipment"><?= ui_icon('plus', 'icon-sm') ?> Ajouter un équipement</button>
                </div>
            </section>

            <section class="card">
                <div class="card-header"><div><h2>3. Motif de la demande</h2><p>Expliquez brièvement l'usage prévu.</p></div></div>
                <div class="card-body">
                    <div class="field" style="margin-bottom:0">
                        <textarea id="reason" name="reason" rows="4" placeholder="Expliquez l'utilisation prévue du matériel…" required aria-label="Motif"></textarea>
                    </div>
                </div>
            </section>
        </div>

        <aside>
            <section class="card">
                <div class="card-header"><h2>Récapitulatif</h2></div>
                <div class="card-body">
                    <ul class="summary-list">
                        <li><span>Équipements différents</span><strong data-recap-lines>0</strong></li>
                        <li><span>Exemplaires au total</span><strong data-recap-units>0</strong></li>
                    </ul>
                </div>
                <div class="card-footer">
                    <button class="btn btn-primary btn-block btn-lg" type="submit" <?= empty($equipments) ? 'disabled' : '' ?>>Envoyer la demande</button>
                    <a class="btn btn-secondary btn-block mt-1" href="/requests">Annuler</a>
                </div>
            </section>
            <div class="callout"><?= ui_icon('info') ?><span>Une fois acceptée, la demande devient un emprunt : le matériel vous est remis par le responsable.</span></div>
        </aside>
    </div>
</form>
