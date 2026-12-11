<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<header class="page-header">
    <div>
        <p class="eyebrow"><?= e((string) $entityLabel) ?> / #<?= (int) $id ?></p>
        <h1>Modifier l'enregistrement</h1>
        <p class="subtitle"><?= e((string) $recordLabel) ?></p>
    </div>
    <div class="page-actions"><a class="btn btn-secondary" href="/management/<?= e((string) $entity) ?>"><?= ui_icon('arrow-left') ?> Retour à la liste</a></div>
</header>

<form class="card form-card" method="post" action="/management/<?= e((string) $entity) ?>/<?= (int) $id ?>/update">
    <div class="card-body">
        <?php if (!empty($notice)): ?>
            <div class="alert alert-warning"><?= ui_icon('alert') ?><div class="alert-body"><?= e((string) $notice) ?></div></div>
        <?php endif; ?>
        <div class="form-grid">
        <?php foreach ($fields as $field): ?>
            <div class="field">
                <label><?= e((string) $field['label']) ?></label>
                <?php if ($field['type'] === 'display'): ?>
                    <input type="text" value="<?= e((string) $field['value']) ?>" readonly>
                <?php elseif ($field['type'] === 'textarea'): ?>
                    <textarea name="<?= e((string) $field['name']) ?>" rows="4" <?= $field['required'] ? 'required' : '' ?>><?= e((string) $field['value']) ?></textarea>
                <?php elseif ($field['type'] === 'select'): ?>
                    <select name="<?= e((string) $field['name']) ?>" <?= $field['required'] ? 'required' : '' ?> <?= $field['readonly'] ? 'disabled' : '' ?>>
                        <?php foreach ($field['options'] as $option): ?>
                            <option value="<?= e((string) $option['value']) ?>" <?= (string) $field['value'] === (string) $option['value'] ? 'selected' : '' ?>><?= e((string) $option['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($field['readonly']): ?>
                        <input type="hidden" name="<?= e((string) $field['name']) ?>" value="<?= e((string) $field['value']) ?>">
                    <?php endif; ?>
                <?php else: ?>
                    <input
                        type="<?= e((string) $field['type']) ?>"
                        name="<?= e((string) $field['name']) ?>"
                        value="<?= e((string) $field['value']) ?>"
                        <?= $field['required'] ? 'required' : '' ?>
                        <?= $field['readonly'] ? 'readonly' : '' ?>
                        <?php foreach ($field['attributes'] as $attribute => $value): ?>
                            <?= e((string) $attribute) ?>="<?= e((string) $value) ?>"
                        <?php endforeach; ?>
                    >
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
    </div>
    <div class="card-footer form-actions" style="margin:0;border-top:1px solid var(--line)">
        <a class="btn btn-secondary" href="/management/<?= e((string) $entity) ?>">Annuler</a>
        <button class="btn btn-primary" type="submit" <?= $entity === 'equipment-unit' && !empty($notice) ? 'disabled' : '' ?>>Enregistrer</button>
    </div>
</form>
