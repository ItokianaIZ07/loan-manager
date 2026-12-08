<section class="page-heading">
    <div>
        <p class="eyebrow">PILOTAGE DU MATÉRIEL</p>
        <h1>Vue générale</h1>
        <p class="subtitle">Suivez les équipements, les demandes et les emprunts de l'université.</p>
    </div><a class="btn btn-primary" href="/equipments/create">＋ Ajouter un équipement</a>
</section>
<section class="stats-grid">
    <?php foreach ([['Équipements', $stats['equipment'], '▤', 'blue'], ['Disponibles', $stats['available'], '✓', 'green'], ['Demandes en attente', $stats['pending'], '◷', 'orange'], ['Emprunts actifs', $stats['active_loans'], '⌁', 'purple']] as [$label, $value, $symbol, $color]): ?>
        <article class="stat-card">
            <div class="stat-top"><span><?= e($label) ?></span><span
                    class="stat-symbol <?= e($color) ?>"><?= e($symbol) ?></span></div>
            <strong><?= (int) $value ?></strong><small>Vue synthétique du parc matériel</small>
        </article>
    <?php endforeach; ?>
</section>
<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Demandes récentes</h2>
            <p>Les demandes nécessitant une attention particulière.</p>
        </div><a class="text-button" href="/requests">Gérer les demandes →</a>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>DEMANDEUR</th>
                    <th>MATÉRIEL</th>
                    <th>DATE</th>
                    <th>STATUT</th>
                    <th>ACTION</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $request): ?>
                    <tr>
                        <td><strong><?= e($request['person']) ?></strong></td>
                        <td><?= e($request['equipment']) ?></td>
                        <td><?= e($request['date']) ?></td>
                        <td><span class="status pending"><?= e($request['status']) ?></span></td>
                        <td><a class="row-link" href="/requests">Examiner →</a></td>
                    </tr><?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>