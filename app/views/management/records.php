<section class="page-heading">
    <div>
        <p class="eyebrow">GESTION DES DONNÉES</p>
        <h1><?= e($entityLabel) ?></h1>
    </div>
    <a class="btn btn-secondary" href="/management">← Toutes les tables</a>
</section>
<section class="panel">
    <div class="table-scroll">
        <table>
            <thead><tr><th>ID</th><th>ENREGISTREMENT</th><th>DÉTAILS</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($records as $record): ?>
                    <tr>
                        <td>#<?= (int) $record['id'] ?></td>
                        <td><?= e($record['label']) ?></td>
                        <td><?= e($record['details']) ?></td>
                        <td><a class="row-link" href="/management/<?= e($entity) ?>/<?= (int) $record['id'] ?>/edit">Modifier →</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$records): ?>
                    <tr><td colspan="4">Aucun enregistrement.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
