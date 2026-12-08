<section class="page-heading">
    <div><p class="eyebrow">DEMANDE / #<?= (int) $request['id'] ?></p><h1>Détail de la demande</h1></div>
    <div class="page-heading-actions">
        <a class="btn btn-secondary" href="/requests">← Mes demandes</a>
        <?php if (\app\services\Access::isStaff($currentUser ?? null)): ?>
            <a class="btn btn-secondary" href="/management/loan-request/<?= (int) $request['id'] ?>/edit">Corriger</a>
        <?php endif; ?>
    </div>
</section>
<section class="panel detail-panel">
    <div>
        <span class="status <?= e(strtolower($request['status'])) ?>"><?= e($request['status']) ?></span>
        <?php if ($isAdmin): ?><p><b>Demandeur :</b> <?= e($request['first_name'] . ' ' . $request['last_name']) ?> (<?= e($request['username']) ?>)</p><?php endif; ?>
        <p><b>Motif :</b> <?= e($request['reason']) ?></p>
        <p><b>Soumise le :</b> <?= e($request['requested_at']) ?></p>
        <p><b>Emprunt souhaité :</b> <?= e($request['borrow_date']) ?></p>
        <p><b>Retour prévu :</b> <?= e($request['return_date']) ?></p>
        <?php if (!empty($request['rejection_reason'])): ?><p><b>Motif du refus :</b> <?= e($request['rejection_reason']) ?></p><?php endif; ?>
        <?php if ($request['loan_id'] !== null): ?><a class="btn btn-primary" href="/loans/<?= (int) $request['loan_id'] ?>">Voir le prêt attribué</a><?php endif; ?>
        <?php if (!$isAdmin && $request['status'] === 'EN_ATTENTE'): ?>
            <form action="/requests/<?= (int) $request['id'] ?>/cancel" method="post">
                <button class="btn btn-secondary">Annuler cette demande</button>
            </form>
        <?php endif; ?>
    </div>
</section>
<section class="panel">
    <div class="panel-heading"><h2>Matériels demandés</h2></div>
    <div class="table-scroll">
        <table>
            <thead><tr><th>ÉQUIPEMENT</th><th>QUANTITÉ</th><?php if (\app\services\Access::isStaff($currentUser ?? null)): ?><th></th><?php endif; ?></tr></thead>
            <tbody>
                <?php foreach ($request['items'] as $item): ?>
                    <tr>
                        <td><?= e($item['equipment_name']) ?></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <?php if (\app\services\Access::isStaff($currentUser ?? null)): ?>
                            <td><a class="row-link" href="/management/loan-request-item/<?= (int) $item['id'] ?>/edit">Modifier →</a></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
