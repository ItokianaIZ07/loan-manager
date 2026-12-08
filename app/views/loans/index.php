<section class="page-heading">
    <div>
        <p class="eyebrow">SUIVI DU MATÉRIEL</p>
        <h1><?= e($isAdmin ? 'Tous les prêts' : 'Mes emprunts') ?></h1>
        <p class="subtitle">Consultez les équipements qui vous ont été remis et leurs échéances.</p>
    </div>
    <div class="page-heading-actions">
        <?php if ($isAdmin): ?>
            <a class="btn btn-secondary" href="/requests/manage">Demandes à traiter</a>
        <?php endif; ?>
        <a class="btn btn-primary" href="/requests/create">＋ Nouvelle demande</a>
    </div>
</section>
<section class="panel">
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>RÉFÉRENCE</th>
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
                        <td>#<?= (int) $loan['id'] ?></td>
                        <td><?= e($loan['items']) ?></td>
                        <td><?= e($loan['borrowed']) ?></td>
                        <td><?= e($loan['due']) ?></td>
                        <td><span class="status <?= e(strtolower($loan['status'])) ?>"><?= e($loan['status']) ?></span></td>
                        <td><a class="row-link" href="/loans/<?= (int) $loan['id'] ?>">Détails →</a></td>
                    </tr><?php endforeach; ?>
                <?php if (empty($loans)): ?>
                    <tr><td colspan="6">Aucun prêt enregistré pour le moment.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>