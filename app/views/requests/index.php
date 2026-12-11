<?php
require_once __DIR__ . '/../partials/helpers.php';

$currentUser = ui_user($currentUser ?? null);
// $isAdmin est envoyé par RequestController::index() ; repli sur le rôle de la session.
$isAdmin = $isAdmin ?? ui_is_admin($currentUser);
$requests = $requests ?? [];
$filters = array_merge([
    'search' => '', 'status' => '', 'equipment' => '',
    'from' => '', 'to' => '', 'sort' => 'requested_at', 'dir' => 'DESC',
], $filters ?? []);
$requestStatuses = $requestStatuses ?? [];
$equipmentOptions = $equipmentOptions ?? [];
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$total = (int) ($total ?? count($requests));
$query = [
    'search' => $filters['search'] !== '' ? $filters['search'] : null,
    'status' => $filters['status'] !== '' ? $filters['status'] : null,
    'equipment' => $filters['equipment'] !== '' ? $filters['equipment'] : null,
    'from' => $filters['from'] !== '' ? $filters['from'] : null,
    'to' => $filters['to'] !== '' ? $filters['to'] : null,
    'sort' => $filters['sort'] !== 'requested_at' ? $filters['sort'] : null,
    'dir' => $filters['dir'] !== 'DESC' ? $filters['dir'] : null,
];
$hasFilter = array_filter($query, static fn($value) => $value !== null) !== [];
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Suivi</p>
        <h1><?= $isAdmin ? 'Toutes les demandes' : 'Mes demandes de matériel' ?></h1>
        <p class="subtitle"><?= $isAdmin ? "Consultez l'état de toutes les demandes de prêt." : "Suivez l'avancement de chacune de vos demandes." ?></p>
    </div>
    <div class="page-actions">
        <?php if ($isAdmin): ?><a class="btn btn-secondary" href="/requests/manage"><?= ui_icon('check-circle') ?> Demandes à traiter</a><?php endif; ?>
        <a class="btn btn-primary" href="/requests/create"><?= ui_icon('plus') ?> Nouvelle demande</a>
    </div>
</header>

<form class="toolbar" method="get" action="/requests" data-live-filter="#requests-results" role="search">
    <label class="search-box"><?= ui_icon('search') ?><input type="search" name="search" value="<?= e((string) $filters['search']) ?>" placeholder="Demandeur, matériel, motif…" aria-label="Rechercher une demande"></label>
    <select class="select" name="status" aria-label="Statut">
        <option value="">Tous les statuts</option>
        <?php foreach ($requestStatuses as $status): ?>
            <option value="<?= (int) $status['id'] ?>" <?= $filters['status'] === (string) $status['id'] ? 'selected' : '' ?>><?= e((string) $status['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select class="select" name="equipment" aria-label="Équipement">
        <option value="">Tous les équipements</option>
        <?php foreach ($equipmentOptions as $equipment): ?>
            <option value="<?= (int) $equipment['id'] ?>" <?= $filters['equipment'] === (string) $equipment['id'] ? 'selected' : '' ?>><?= e((string) $equipment['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="field"><span>Demandée depuis</span><input class="input" type="date" name="from" value="<?= e((string) $filters['from']) ?>" aria-label="Demandée depuis"></label>
    <label class="field"><span>Jusqu'au</span><input class="input" type="date" name="to" value="<?= e((string) $filters['to']) ?>" aria-label="Demandée jusqu'au"></label>
    <select class="select" name="sort" aria-label="Trier par">
        <option value="requested_at" <?= $filters['sort'] === 'requested_at' ? 'selected' : '' ?>>Date de demande</option>
        <option value="desired_borrow_date" <?= $filters['sort'] === 'desired_borrow_date' ? 'selected' : '' ?>>Date d'emprunt souhaitée</option>
        <option value="expected_return_date" <?= $filters['sort'] === 'expected_return_date' ? 'selected' : '' ?>>Date de retour prévue</option>
        <option value="status" <?= $filters['sort'] === 'status' ? 'selected' : '' ?>>Statut</option>
        <?php if ($isAdmin): ?><option value="requester" <?= $filters['sort'] === 'requester' ? 'selected' : '' ?>>Demandeur</option><?php endif; ?>
    </select>
    <select class="select" name="dir" aria-label="Sens du tri">
        <option value="DESC" <?= $filters['dir'] === 'DESC' ? 'selected' : '' ?>>Décroissant</option>
        <option value="ASC" <?= $filters['dir'] === 'ASC' ? 'selected' : '' ?>>Croissant</option>
    </select>
    <noscript><button class="btn btn-secondary" type="submit">Rechercher</button></noscript>
    <?php if ($hasFilter): ?><a class="catalog-reset" href="/requests" data-reset>Réinitialiser</a><?php endif; ?>
</form>

<div id="requests-results">
    <section class="card">
        <?php if (empty($requests)): ?>
            <div class="empty-state">
                <div class="empty-icon"><?= ui_icon('clipboard') ?></div>
                <h3><?= $hasFilter ? 'Aucune demande trouvée' : 'Aucune demande enregistrée' ?></h3>
                <p><?= $hasFilter ? 'Aucune demande ne correspond aux critères choisis.' : 'Parcourez le catalogue et envoyez une demande d’emprunt.' ?></p>
                <?php if ($hasFilter): ?><a class="btn btn-secondary" href="/requests">Réinitialiser les filtres</a><?php else: ?><a class="btn btn-primary" href="/requests/create"><?= ui_icon('plus') ?> Nouvelle demande</a><?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Référence</th><?php if ($isAdmin): ?><th>Demandeur</th><?php endif; ?><th>Date</th><th>Équipements</th><th>Retour prévu</th><th>Statut</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($requests as $r): ?>
                        <tr>
                            <td><strong>#<?= (int) $r['id'] ?></strong></td>
                            <?php if ($isAdmin): ?><td><?= e(trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''))) ?></td><?php endif; ?>
                            <td><?= e((string) $r['date']) ?></td>
                            <td class="table-clip"><?= e((string) $r['items']) ?></td>
                            <td><?= e((string) $r['return']) ?></td>
                            <td><?= ui_badge($r['status']) ?></td>
                            <td class="actions"><a class="row-link" href="/requests/<?= (int) $r['id'] ?>">Détails <?= ui_icon('arrow-right', 'icon-sm') ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= ui_pagination($page, $totalPages, $total, '/requests', $query, 'demande(s)') ?>
        <?php endif; ?>
    </section>
</div>
