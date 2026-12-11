<?php
require_once __DIR__ . '/../partials/helpers.php';

$stats = $stats ?? [];
$requests = $requests ?? [];
$dailyRequests = $dailyRequests ?? [];
$period = $period ?? 'today';
$late = (int) ($stats['late_loans'] ?? 0);

// Indicateurs de la version de référence : $stats['equipment'|'available'|'pending'|'active_loans'].
$periodLabels = [
    'today' => ['Demandes du jour', 'Déposées aujourd’hui'],
    '7d' => ['Demandes (7 jours)', 'Déposées sur les 7 derniers jours'],
    '30d' => ['Demandes (30 jours)', 'Déposées sur les 30 derniers jours'],
];
$requestPeriodLabel = $periodLabels[$period] ?? $periodLabels['today'];
$chartValues = array_column($dailyRequests, 'total');
$chartMax = max(1, $chartValues === [] ? 0 : max($chartValues));
$chartTickCount = min(4, $chartMax);
$chartLabelInterval = max(1, (int) ceil(count($dailyRequests) / 6));
$chartPlotLeft = 48;
$chartPlotTop = 18;
$chartPlotWidth = 720;
$chartPlotHeight = 176;
$chartBottom = $chartPlotTop + $chartPlotHeight;
$chartSlotWidth = $chartPlotWidth / max(1, count($dailyRequests));
$cards = [
    ['Équipements',        (int) ($stats['equipment'] ?? 0),    'box',          'blue',   'Modèles au catalogue',     '/equipments'],
    ['Disponibles',        (int) ($stats['available'] ?? 0),    'check-circle', 'green',  'Prêts à être empruntés',   '/equipments?available=1'],
    [$requestPeriodLabel[0], (int) ($stats['requests_in_period'] ?? 0), 'calendar', 'blue', $requestPeriodLabel[1], '/requests'],
    ['Demandes en attente', (int) ($stats['pending'] ?? 0),     'clipboard',    'orange', 'En attente de décision',   '/requests/manage'],
    ['Emprunts actifs',    (int) ($stats['active_loans'] ?? 0), 'repeat',       'purple', $late > 0 ? $late . ' en retard' : 'Prêts en cours', '/loans'],
];
$statusRows = [
    'DISPONIBLE'  => 'ok',
    'EMPRUNTE'    => '',
    'MAINTENANCE' => 'low',
    'RETIRE'      => 'empty',
];
$totalUnits = max(1, (int) ($unitTotalSum ?? 0));
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Pilotage du matériel</p>
        <h1>Vue générale</h1>
        <p class="subtitle">Suivez les équipements, les demandes et les emprunts de l'université.</p>
    </div>
    <div class="page-actions">
        <form class="dashboard-period-filter" method="get" action="/dashboard">
            <label for="dashboard-period">Période des demandes</label>
            <select class="select" id="dashboard-period" name="period" data-autosubmit>
                <option value="today" <?= $period === 'today' ? 'selected' : '' ?>>Aujourd’hui</option>
                <option value="7d" <?= $period === '7d' ? 'selected' : '' ?>>7 derniers jours</option>
                <option value="30d" <?= $period === '30d' ? 'selected' : '' ?>>30 derniers jours</option>
            </select>
            <noscript><button class="btn btn-secondary" type="submit">Appliquer</button></noscript>
        </form>
        <a class="btn btn-secondary" href="/returns/create"><?= ui_icon('return') ?> Enregistrer un retour</a>
        <a class="btn btn-primary" href="/equipments/create"><?= ui_icon('plus') ?> Ajouter un équipement</a>
    </div>
</header>

<?php if ($late > 0): ?>
    <div class="alert alert-error" role="alert">
        <?= ui_icon('alert') ?>
        <div class="alert-body"><strong><?= $late ?> emprunt(s) en retard.</strong> Relancez les emprunteurs ou enregistrez le retour du matériel.</div>
        <a class="btn btn-sm btn-outline-danger" href="/loans">Voir les emprunts</a>
    </div>
<?php endif; ?>

<section class="stats-grid" aria-label="Indicateurs">
    <?php foreach ($cards as [$label, $value, $icon, $tone, $foot, $href]): ?>
        <a class="stat-card" href="<?= e($href) ?>">
            <div class="stat-top"><span><?= e($label) ?></span><span class="stat-icon <?= e($tone) ?>"><?= ui_icon($icon) ?></span></div>
            <div class="stat-value"><?= $value ?></div>
            <div class="stat-foot"><?= e($foot) ?></div>
        </a>
    <?php endforeach; ?>
</section>

<section class="card request-trend-card" aria-labelledby="request-trend-heading">
    <div class="card-header">
        <div>
            <h2 id="request-trend-heading">Évolution des demandes</h2>
            <p>Demandes déposées par jour sur la période sélectionnée.</p>
        </div>
    </div>
    <div class="request-trend-scroll" role="region" aria-label="Graphique des demandes, défilement horizontal possible" tabindex="0">
        <svg class="request-trend-chart" viewBox="0 0 800 240" role="img" aria-labelledby="request-trend-title request-trend-description">
            <title id="request-trend-title">Nombre de demandes déposées chaque jour</title>
            <desc id="request-trend-description">
                <?= (int) ($stats['requests_in_period'] ?? 0) ?> demande(s) au total sur <?= count($dailyRequests) ?> jour(s). Chaque barre représente une journée.
            </desc>
            <?php for ($tick = 0; $tick <= $chartTickCount; $tick++): ?>
                <?php
                $tickY = $chartBottom - ($chartPlotHeight * $tick / $chartTickCount);
                $tickValue = (int) round($chartMax * $tick / $chartTickCount);
                ?>
                <line class="request-chart-gridline" x1="<?= $chartPlotLeft ?>" y1="<?= $tickY ?>" x2="<?= $chartPlotLeft + $chartPlotWidth ?>" y2="<?= $tickY ?>"></line>
                <text class="request-chart-axis" x="<?= $chartPlotLeft - 8 ?>" y="<?= $tickY + 4 ?>" text-anchor="end"><?= $tickValue ?></text>
            <?php endfor; ?>
            <?php foreach ($dailyRequests as $index => $point): ?>
                <?php
                $value = (int) $point['total'];
                $barHeight = $chartPlotHeight * $value / $chartMax;
                $barWidth = min(22, $chartSlotWidth * 0.68);
                $barX = $chartPlotLeft + ($index * $chartSlotWidth) + (($chartSlotWidth - $barWidth) / 2);
                $barY = $chartBottom - max(2, $barHeight);
                ?>
                <rect class="request-chart-bar" x="<?= $barX ?>" y="<?= $barY ?>" width="<?= $barWidth ?>" height="<?= max(2, $barHeight) ?>" rx="3">
                    <title><?= e($point['date']) ?>: <?= $value ?> demande(s)</title>
                </rect>
                <?php if ($index % $chartLabelInterval === 0 || $index === count($dailyRequests) - 1): ?>
                    <text class="request-chart-axis request-chart-date" x="<?= $chartPlotLeft + (($index + 0.5) * $chartSlotWidth) ?>" y="226" text-anchor="middle"><?= e($point['label']) ?></text>
                <?php endif; ?>
            <?php endforeach; ?>
        </svg>
    </div>
    <p class="request-chart-summary"><?= (int) ($stats['requests_in_period'] ?? 0) ?> demande(s) au total pour cette période.</p>
</section>

<div class="grid grid-main-wide">
    <section class="card">
        <div class="card-header">
            <div><h2>Demandes récentes</h2><p>Les demandes nécessitant une attention particulière.</p></div>
            <a class="text-button" href="/requests/manage">Gérer les demandes →</a>
        </div>
        <?php if (empty($requests)): ?>
            <div class="empty-state">
                <div class="empty-icon"><?= ui_icon('check-circle') ?></div>
                <h3>Tout est à jour</h3>
                <p>Aucune demande n'attend de décision pour le moment.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Demandeur</th><th>Matériel</th><th>Date</th><th>Statut</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($requests as $r): ?>
                        <?php $person = (string) ($r['person'] ?? ''); ?>
                        <tr>
                            <td>
                                <div class="cell-user">
                                    <span class="avatar avatar-sm"><?= e(ui_first_upper($person)) ?></span>
                                    <div><strong><?= e($person) ?></strong><?php if (isset($r['id'])): ?><span class="cell-sub">Demande #<?= (int) $r['id'] ?></span><?php endif; ?></div>
                                </div>
                            </td>
                            <td class="table-clip"><?= e((string) ($r['equipment'] ?? '')) ?></td>
                            <td><?= e((string) ($r['date'] ?? '')) ?></td>
                            <td><?= ui_badge($r['status'] ?? 'EN_ATTENTE') ?></td>
                            <?php /* Le lien vers la demande n'est précis que si le contrôleur envoie l'id ; sinon, liste des demandes à traiter. */ ?>
                            <td class="actions"><a class="btn btn-sm btn-secondary" href="<?= isset($r['id']) ? '/requests/' . (int) $r['id'] : '/requests/manage' ?>">Examiner</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <?php /* Blocs facultatifs : affichés seulement si le contrôleur envoie $unitTotals / $lateLoans. */ ?>
    <?php if (isset($unitTotals) || isset($lateLoans)): ?>
    <div>
        <?php if (isset($unitTotals)): ?>
            <section class="card">
                <div class="card-header"><div><h2>État du parc</h2><p><?= (int) ($unitTotalSum ?? 0) ?> exemplaire(s) au total</p></div><a class="text-button" href="/equipments">Catalogue →</a></div>
                <div class="card-body dist">
                    <?php foreach ($statusRows as $key => $cls): ?>
                        <?php $n = (int) ($unitTotals[$key] ?? 0); ?>
                        <div class="dist-row">
                            <div class="dist-head"><span><?= e(ui_status_label($key)) ?></span><strong><?= $n ?></strong></div>
                            <div class="progress <?= e($cls) ?>"><span style="width: <?= (int) round($n / $totalUnits * 100) ?>%"></span></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (isset($lateLoans)): ?>
            <section class="card last">
                <div class="card-header"><div><h2>Retours en retard</h2><p>Échéance dépassée</p></div></div>
                <?php if (empty($lateLoans)): ?>
                    <div class="card-body text-muted text-center">Aucun retard 🎉</div>
                <?php else: ?>
                    <ul class="list">
                        <?php foreach ($lateLoans as $l): ?>
                            <li class="list-item">
                                <span class="list-icon red"><?= ui_icon('alert') ?></span>
                                <div class="grow"><a class="title" href="/loans/<?= (int) $l['id'] ?>"><?= e((string) ($l['borrower'] ?? '')) ?></a><div class="sub">Emprunt #<?= (int) $l['id'] ?> · dû le <?= e((string) ($l['due'] ?? '')) ?></div></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
