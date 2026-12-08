<section class="page-heading">
    <div>
        <p class="eyebrow">RÉCEPTION DU MATÉRIEL</p>
        <h1>Historique des retours</h1>
        <p class="subtitle">Consultez les retours enregistrés pour chaque emprunteur.</p>
    </div><a class="btn btn-primary" href="/returns/create">＋ Enregistrer un retour</a>
</section>
<section class="panel">
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>RETOUR</th>
                    <th>EMPRUNT</th>
                    <th>DATE</th>
                    <th>EMPRUNTEUR</th>
                    <th>ÉQUIPEMENT(S)</th>
                    <th></th>
                </tr>
            </thead>
            <tbody><?php foreach ($returns as $item): ?>
                    <tr>
                        <td>#<?= (int) $item['id'] ?></td>
                        <td>#<?= (int) $item['loan'] ?></td>
                        <td><?= e($item['date']) ?></td>
                        <td><?= e($item['received_by']) ?></td>
                        <td><?= e($item['items']) ?></td>
                        <td><a class="row-link" href="/management/return-record/<?= (int) $item['id'] ?>/edit">Corriger →</a></td>
                    </tr><?php endforeach; ?>
                <?php if (empty($returns)): ?>
                    <tr>
                        <td colspan="6">Aucun retour enregistré.</td>
                    </tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>