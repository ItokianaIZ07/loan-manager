<?php
require_once __DIR__ . '/../partials/helpers.php';

$currentUser = ui_user($currentUser ?? null);
$stats = $stats ?? [];
$requests = $requests ?? [];
$late = (int) ($stats['late_loans'] ?? 0);

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Bonjour' : ($hour < 18 ? 'Bon après-midi' : 'Bonsoir');

$cards = [
    ['Mes demandes',      (int) ($stats['requests'] ?? 0),     'clipboard', 'blue',   'Toutes vos demandes',      '/requests'],
    ['En attente',        (int) ($stats['pending'] ?? 0),      'clock',     'orange', 'En cours de validation',   '/requests'],
    ['Emprunts en cours', (int) ($stats['active_loans'] ?? 0), 'repeat',    'purple', 'Matériel entre vos mains', '/loans'],
    ['Retards',           $late,                               'alert',     $late > 0 ? 'red' : 'green', $late > 0 ? 'À rendre au plus vite' : 'Tout est à jour', '/loans'],
];
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Votre espace</p>
        <h1><?= $greeting ?>, <?= e((string) ($currentUser['first_name'] ?? 'vous')) ?> 👋</h1>
        <p class="subtitle">Retrouvez le résumé de vos demandes et de vos emprunts.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="/equipments"><?= ui_icon('box') ?> Parcourir le catalogue</a>
        <a class="btn btn-primary" href="/requests/create"><?= ui_icon('plus') ?> Nouvelle demande</a>
    </div>
</header>

<?php if ($late > 0): ?>
    <div class="alert alert-error" role="alert">
        <?= ui_icon('alert') ?>
        <div class="alert-body"><strong>Vous avez <?= $late ?> emprunt(s) en retard.</strong> Merci de rapporter le matériel au responsable dès que possible.</div>
        <a class="btn btn-sm btn-outline-danger" href="/loans">Voir mes emprunts</a>
    </div>
<?php endif; ?>

<section class="stats-grid" aria-label="Indicateurs">
    <?php foreach ($cards as [$label, $value, $icon, $tone, $foot, $href]): ?>
        <a class="stat-card<?= $tone === 'red' ? ' is-alert' : '' ?>" href="<?= e($href) ?>">
            <div class="stat-top"><span><?= e($label) ?></span><span class="stat-icon <?= e($tone) ?>"><?= ui_icon($icon) ?></span></div>
            <div class="stat-value"><?= $value ?></div>
            <div class="stat-foot"><?= e($foot) ?></div>
        </a>
    <?php endforeach; ?>
</section>

<div class="grid grid-main-wide">
    <section class="card">
        <div class="card-header">
            <div><h2>Mes dernières demandes</h2><p>Suivez le traitement de vos demandes de matériel.</p></div>
            <a class="text-button" href="/requests">Tout voir →</a>
        </div>
        <?php if (empty($requests)): ?>
            <div class="empty-state">
                <div class="empty-icon"><?= ui_icon('clipboard') ?></div>
                <h3>Aucune demande pour l'instant</h3>
                <p>Choisissez un équipement dans le catalogue et envoyez votre première demande.</p>
                <a class="btn btn-primary" href="/requests/create"><?= ui_icon('plus') ?> Nouvelle demande</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Référence</th><th>Date de demande</th><th>Retour prévu</th><th>Statut</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($requests as $r): ?>
                        <tr>
                            <td><strong>#<?= (int) $r['id'] ?></strong></td>
                            <td><?= e((string) $r['requested_at']) ?></td>
                            <td><?= e((string) $r['expected_return_date']) ?></td>
                            <td><?= ui_badge($r['status']) ?></td>
                            <td class="actions"><a class="row-link" href="/requests/<?= (int) $r['id'] ?>">Détails <?= ui_icon('arrow-right', 'icon-sm') ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <div>
        <?php /* Ces deux blocs ne s'affichent que si le contrôleur envoie $activeLoans : sinon on n'affirme rien. */ ?>
        <?php if (isset($activeLoans)): ?>
            <section class="card">
                <div class="card-header"><div><h2>Prochaines échéances</h2><p>Emprunts à rendre</p></div></div>
                <?php if (empty($activeLoans)): ?>
                    <div class="card-body text-muted text-center">Aucun emprunt en cours.</div>
                <?php else: ?>
                    <ul class="list">
                        <?php foreach ($activeLoans as $l): ?>
                            <li class="list-item">
                                <span class="list-icon orange"><?= ui_icon('calendar') ?></span>
                                <div class="grow">
                                    <a class="title" href="/loans/<?= (int) $l['id'] ?>">Emprunt #<?= (int) $l['id'] ?></a>
                                    <div class="sub table-clip"><?= e((string) ($l['items'] ?? '')) ?></div>
                                </div>
                                <div class="text-sm nowrap text-muted"><?= e((string) ($l['due'] ?? '')) ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <section class="card last">
            <div class="card-header"><h2>Raccourcis</h2></div>
            <div class="card-body quick-actions">
                <a class="quick-action" href="/requests/create"><span class="list-icon"><?= ui_icon('plus') ?></span>Nouvelle demande<?= ui_icon('arrow-right', 'icon-sm') ?></a>
                <a class="quick-action" href="/equipments?available=1"><span class="list-icon green"><?= ui_icon('check-circle') ?></span>Matériel disponible<?= ui_icon('arrow-right', 'icon-sm') ?></a>
                <a class="quick-action" href="/loans"><span class="list-icon orange"><?= ui_icon('repeat') ?></span>Mes emprunts<?= ui_icon('arrow-right', 'icon-sm') ?></a>
            </div>
        </section>
    </div>
</div>
