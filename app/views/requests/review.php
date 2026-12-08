<section class="page-heading">
    <div><p class="eyebrow">ADMINISTRATION</p><h1>Demandes à traiter</h1><p class="subtitle">L'acceptation attribue immédiatement les exemplaires disponibles.</p></div>
    <a class="btn btn-secondary" href="/requests">Toutes les demandes</a>
</section>
<section class="panel">
    <div class="table-scroll">
        <table>
            <thead><tr><th>DEMANDEUR</th><th>ÉQUIPEMENTS</th><th>EMPRUNT SOUHAITÉ</th><th>DÉCISION</th></tr></thead>
            <tbody>
                <?php foreach ($requests as $request): ?>
                    <tr>
                        <td><?= e($request['person']) ?></td>
                        <td><?= e($request['equipment']) ?></td>
                        <td><?= e($request['date']) ?></td>
                        <td>
                            <a class="row-link" href="/requests/<?= (int) $request['id'] ?>">Détails</a>
                            <form action="/requests/<?= (int) $request['id'] ?>/decision" method="post" class="inline-actions">
                                <button class="action-small approve" name="decision" value="ACCEPTER">Accepter et attribuer</button>
                            </form>
                            <form action="/requests/<?= (int) $request['id'] ?>/decision" method="post" class="inline-actions">
                                <input type="hidden" name="decision" value="REFUSER">
                                <input type="text" name="rejection_reason" maxlength="1000" required placeholder="Motif du refus">
                                <button class="action-small deny">Refuser</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($requests)): ?>
                    <tr><td colspan="4">Aucune demande en attente.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
