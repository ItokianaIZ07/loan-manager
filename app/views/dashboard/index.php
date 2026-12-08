<section class="page-heading">
    <div>
        <p class="eyebrow">VOTRE ESPACE</p>
        <h1>Bonjour <?= e($currentUser['first_name'] ?? 'Utilisateur') ?> 👋</h1>
        <p class="subtitle">Retrouvez ici le résumé de votre activité universitaire.</p>
    </div>
    <a class="btn btn-primary" href="/requests/create">＋ Nouvelle demande</a>
</section>
<section class="stats-grid">
    <?php foreach ([['Mes demandes', $stats['requests'] ?? 0, '▤', 'blue'], ['En attente', $stats['pending'] ?? 0, '◷', 'orange'], ['Emprunts en cours', $stats['active_loans'] ?? 0, '⌁', 'purple'], ['Retards', $stats['late_loans'] ?? 0, '!', 'green']] as [$label, $value, $symbol, $color]): ?>
        <article class="stat-card">
            <div class="stat-top"><span><?= e($label) ?></span><span
                    class="stat-symbol <?= e($color) ?>"><?= e($symbol) ?></span></div>
            <strong><?= (int) $value ?></strong><small>Mis à jour selon votre activité</small>
        </article>
    <?php endforeach; ?>
</section>
<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Mes dernières demandes</h2>
            <p>Suivez le traitement de vos demandes de matériel.</p>
        </div><a class="text-button" href="/requests">Tout voir →</a>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>RÉFÉRENCE</th>
                    <th>DATE DE DEMANDE</th>
                    <th>RETOUR PRÉVU</th>
                    <th>STATUT</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($requests ?? []) as $request): ?>
                    <tr>
                        <td><strong>#<?= (int) $request['id'] ?></strong></td>
                        <td><?= e($request['requested_at']) ?></td>
                        <td><?= e($request['expected_return_date']) ?></td>
                        <td><span
                                class="status <?= e(strtolower($request['status'])) ?>"><?= e($request['status']) ?></span>
                        </td>
                        <td><a class="row-link" href="/requests/<?= (int) $request['id'] ?>">Détails →</a></td>
                    </tr><?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>