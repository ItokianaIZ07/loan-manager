<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<header class="page-header">
    <div>
        <p class="eyebrow">Administration</p>
        <h1>Gestion des données</h1>
        <p class="subtitle">Choisissez une table pour consulter et corriger ses enregistrements.</p>
    </div>
</header>

<section class="card">
    <ul class="list">
        <?php foreach (($entities ?? []) as $slug => [$label, $description]): ?>
            <li class="list-item">
                <span class="list-icon"><?= ui_icon('tool') ?></span>
                <div class="grow"><a class="title" href="/management/<?= e((string) $slug) ?>"><?= e((string) $label) ?></a><div class="sub"><?= e((string) $description) ?></div></div>
                <a class="row-link" href="/management/<?= e((string) $slug) ?>">Consulter <?= ui_icon('arrow-right', 'icon-sm') ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<section class="card">
    <div class="card-header"><h2>Référentiels protégés</h2></div>
    <div class="card-body"><p>Les rôles et les libellés des statuts restent verrouillés : ils pilotent les autorisations et les transitions du workflow.</p></div>
</section>
