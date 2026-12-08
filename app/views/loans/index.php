<?php $isStaff = $isStaff ?? false; ?>
<section class="page-heading">
    <div>
        <p class="eyebrow">SUIVI DU MATÉRIEL</p>
        <h1><?= $isStaff ? 'Emprunts' : 'Mes emprunts' ?></h1>
        <p class="subtitle">
            <?= $isStaff ? 'Suivez tous les prêts en cours et terminés.' : 'Consultez les équipements qui vous ont été remis et leurs échéances.' ?>
        </p>
    </div>
</section>
<section class="panel">
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>RÉFÉRENCE</th><?php if ($isStaff): ?>
                        <th>EMPRUNTEUR</th><?php endif; ?>
                    <th>ÉQUIPEMENT(S)</th>
                    <th>DATE DE REMISE</th>
                    <th>RETOUR PRÉVU</th>
                    <th>STATUT</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($loans as $loan): ?>
                    <tr>
                        <td>#<?= (int) $loan['id'] ?></td><?php if ($isStaff): ?>
                            <td><?= e($loan['borrower']) ?></td><?php endif; ?>
                        <td><?= e($loan['items']) ?></td>
                        <td><?= e($loan['borrowed']) ?></td>
                        <td><?= e($loan['due']) ?></td>
                        <td><span class="status <?= e(strtolower($loan['status'])) ?>"><?= e($loan['status']) ?></span></td>
                        <td><a class="row-link" href="/loans/<?= (int) $loan['id'] ?>">Détails →</a></td>
                    </tr><?php endforeach; ?>
                <?php if (empty($loans)): ?>
                    <tr>
                        <td colspan="<?= $isStaff ? 7 : 6 ?>">Aucun emprunt.</td>
                    </tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (($totalPages ?? 1) > 1): ?>
        <div class="form-actions">
            <?php if ($page > 1): ?><a class="btn btn-secondary" href="/loans?page=<?= (int) $page - 1 ?>">←
                    Précédent</a><?php endif; ?>
            <span>Page <?= (int) $page ?> / <?= (int) $totalPages ?></span>
            <?php if ($page < $totalPages): ?><a class="btn btn-secondary" href="/loans?page=<?= (int) $page + 1 ?>">Suivant
                    →</a><?php endif; ?>
        </div>
    <?php endif; ?>
</section>