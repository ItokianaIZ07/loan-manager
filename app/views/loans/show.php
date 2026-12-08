<section class="page-heading">
    <div>
        <p class="eyebrow">EMPRUNT / #<?= (int) $loan['id'] ?></p>
        <h1>Détail de l'emprunt</h1>
    </div>
    <a class="btn btn-secondary" href="/loans">← <?= e($isAdmin ? 'Tous les prêts' : 'Mes emprunts') ?></a>
</section>
<section class="panel detail-panel">
    <div>
        <span class="status loaned"><?= e($loan['status']) ?></span>
        <p><b>Emprunteur :</b> <?= e($loan['first_name'] . ' ' . $loan['last_name']) ?></p>
        <p><b>Remis le :</b> <?= e($loan['borrowed']) ?></p>
        <p><b>Retour prévu :</b> <?= e($loan['due']) ?></p>
        <?php if (\app\services\Access::isStaff($currentUser ?? null)): ?>
            <a class="btn btn-secondary" href="/management/loan/<?= (int) $loan['id'] ?>/edit">Corriger les dates</a>
        <?php endif; ?>
        <?php if ($isAdmin && !empty($loan['pending_items'])): ?>
            <a class="btn btn-primary" href="/returns/create?loan=<?= (int) $loan['id'] ?>">Enregistrer un retour</a>
        <?php endif; ?>
    </div>
</section>
<section class="panel">
    <div class="panel-heading"><h2>Exemplaires attribués</h2></div>
    <div class="table-scroll">
        <table>
            <thead><tr><th>INVENTAIRE</th><th>ÉQUIPEMENT</th><th>ÉTAT À LA REMISE</th><th>RETOUR</th><?php if (\app\services\Access::isStaff($currentUser ?? null)): ?><th></th><?php endif; ?></tr></thead>
            <tbody>
                <?php foreach ($loan['items'] as $item): ?>
                    <tr>
                        <td>#<?= (int) $item['id_equipment_unit'] ?></td>
                        <td><?= e($item['equipment_name']) ?></td>
                        <td><?= e($item['unit_condition']) ?></td>
                        <td><?= (bool) $item['is_returned'] ? 'Rendu' : 'En attente' ?></td>
                        <?php if (\app\services\Access::isStaff($currentUser ?? null)): ?>
                            <td><a class="row-link" href="/management/loan-item/<?= (int) $item['id'] ?>/edit">Corriger →</a></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($loan['items'])): ?>
                    <tr><td colspan="<?= \app\services\Access::isStaff($currentUser ?? null) ? 5 : 4 ?>">Aucun exemplaire associé à ce prêt.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
