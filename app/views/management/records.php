<?php
require_once __DIR__ . '/../partials/helpers.php';

$records = $records ?? [];
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Gestion des données</p>
        <h1><?= e((string) $entityLabel) ?></h1>
    </div>
    <div class="page-actions"><a class="btn btn-secondary" href="/management"><?= ui_icon('arrow-left') ?> Toutes les tables</a></div>
</header>

<section class="card">
    <?php if (empty($records)): ?>
        <div class="empty-state"><div class="empty-icon"><?= ui_icon('layers') ?></div><h3>Aucun enregistrement</h3></div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>ID</th><th>Enregistrement</th><th>Détails</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($records as $record): ?>
                    <tr>
                        <td><strong>#<?= (int) $record['id'] ?></strong></td>
                        <td><?= e((string) $record['label']) ?></td>
                        <td class="table-clip"><?= e((string) $record['details']) ?></td>
                        <td class="actions"><a class="row-link" href="/management/<?= e((string) $entity) ?>/<?= (int) $record['id'] ?>/edit">Modifier <?= ui_icon('arrow-right', 'icon-sm') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
