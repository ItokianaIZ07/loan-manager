<section class="page-heading">
    <div>
        <p class="eyebrow">SUIVI</p>
        <h1><?= e($isAdmin ? 'Toutes les demandes' : 'Mes demandes') ?></h1>
        <p class="subtitle">Consultez l'état des demandes de prêt.</p>
    </div>
    <div class="page-heading-actions">
        <?php if ($isAdmin): ?><a class="btn btn-secondary" href="/requests/manage">Demandes à traiter</a><?php endif; ?>
        <a class="btn btn-primary" href="/requests/create">＋ Nouvelle demande</a>
    </div>
</section>
<section class="panel">
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>RÉFÉRENCE</th><?php if ($isAdmin): ?>
                        <th>DEMANDEUR</th><?php endif; ?>
                    <th>DATE</th>
                    <th>ÉQUIPEMENTS</th>
                    <th>RETOUR PRÉVU</th>
                    <th>STATUT</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $request): ?>
                    <tr>
                        <td>#<?= (int) $request['id'] ?></td><?php if ($isAdmin): ?>
                            <td><?= e($request['first_name'] . ' ' . $request['last_name']) ?></td><?php endif; ?>
                        <td><?= e($request['date']) ?></td>
                        <td><?= e($request['items']) ?></td>
                        <td><?= e($request['return']) ?></td>
                        <td><span
                                class="status <?= e(strtolower($request['status'])) ?>"><?= e($request['status']) ?></span>
                        </td>
                        <td><a class="row-link" href="/requests/<?= (int) $request['id'] ?>">Détails →</a></td>
                    </tr><?php endforeach; ?>
                <?php if (empty($requests)): ?>
                    <tr>
                        <td colspan="<?= $isAdmin ? 7 : 6 ?>">Aucune demande enregistrée pour le moment.</td>
                    </tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>