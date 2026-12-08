<section class="page-heading">
    <div>
        <p class="eyebrow">ADMINISTRATION</p>
        <h1>Gestion des données</h1>
        <p class="subtitle">Choisissez une table pour consulter et corriger ses enregistrements.</p>
    </div>
</section>
<section class="panel">
    <div class="management-grid">
        <?php foreach ($entities as $slug => [$label, $description]): ?>
            <a class="management-card" href="/management/<?= e($slug) ?>">
                <strong><?= e($label) ?></strong>
                <span><?= e($description) ?></span>
                <span class="row-link">Consulter →</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<section class="panel">
    <div class="panel-heading"><h2>Référentiels protégés</h2></div>
    <p>Les rôles et les libellés des statuts restent verrouillés : ils pilotent les autorisations et les transitions du workflow.</p>
</section>
