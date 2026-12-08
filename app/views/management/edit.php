<section class="page-heading">
    <div>
        <p class="eyebrow"><?= e($entityLabel) ?> / #<?= (int) $id ?></p>
        <h1>Modifier l’enregistrement</h1>
        <p class="subtitle"><?= e($recordLabel) ?></p>
    </div>
    <a class="btn btn-secondary" href="/management/<?= e($entity) ?>">← Retour à la liste</a>
</section>
<section class="panel form-panel">
    <?php if (!empty($notice)): ?>
        <p class="management-notice"><?= e($notice) ?></p>
    <?php endif; ?>
    <form method="post" action="/management/<?= e($entity) ?>/<?= (int) $id ?>/update">
        <?php foreach ($fields as $field): ?>
            <label class="field">
                <span><?= e($field['label']) ?></span>
                <?php if ($field['type'] === 'display'): ?>
                    <input type="text" value="<?= e((string) $field['value']) ?>" readonly>
                <?php elseif ($field['type'] === 'textarea'): ?>
                    <textarea name="<?= e($field['name']) ?>" rows="4" <?= $field['required'] ? 'required' : '' ?>><?= e((string) $field['value']) ?></textarea>
                <?php elseif ($field['type'] === 'select'): ?>
                    <select name="<?= e($field['name']) ?>" <?= $field['required'] ? 'required' : '' ?> <?= $field['readonly'] ? 'disabled' : '' ?>>
                        <?php foreach ($field['options'] as $option): ?>
                            <option value="<?= e($option['value']) ?>" <?= (string) $field['value'] === (string) $option['value'] ? 'selected' : '' ?>>
                                <?= e($option['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($field['readonly']): ?>
                        <input type="hidden" name="<?= e($field['name']) ?>" value="<?= e((string) $field['value']) ?>">
                    <?php endif; ?>
                <?php else: ?>
                    <input
                        type="<?= e($field['type']) ?>"
                        name="<?= e($field['name']) ?>"
                        value="<?= e((string) $field['value']) ?>"
                        <?= $field['required'] ? 'required' : '' ?>
                        <?= $field['readonly'] ? 'readonly' : '' ?>
                        <?php foreach ($field['attributes'] as $attribute => $value): ?>
                            <?= e($attribute) ?>="<?= e((string) $value) ?>"
                        <?php endforeach; ?>
                    >
                <?php endif; ?>
            </label>
        <?php endforeach; ?>
        <div class="form-actions">
            <a class="btn btn-secondary" href="/management/<?= e($entity) ?>">Annuler</a>
            <button class="btn btn-primary" type="submit" <?= $entity === 'equipment-unit' && !empty($notice) ? 'disabled' : '' ?>>Enregistrer</button>
        </div>
    </form>
</section>
