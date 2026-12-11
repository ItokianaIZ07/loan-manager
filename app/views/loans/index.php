<?php
require_once __DIR__ . '/../partials/helpers.php';

$currentUser = ui_user($currentUser ?? null);
// $isStaff est envoyé par LoanController::index() ; repli sur le rôle de la session.
$isStaff = $isStaff ?? ui_is_staff($currentUser);
$isAdmin = ui_is_admin($currentUser);
$loans = $loans ?? [];
$filters = array_merge([
    'search' => '', 'status' => '', 'equipment' => '',
    'from' => '', 'to' => '', 'sort' => 'created_at', 'dir' => 'DESC',
], $filters ?? []);
$loanStatuses = $loanStatuses ?? [];
$equipmentOptions = $equipmentOptions ?? [];
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$total = (int) ($total ?? count($loans));
$query = [
    'search' => $filters['search'] !== '' ? $filters['search'] : null,
    'status' => $filters['status'] !== '' ? $filters['status'] : null,
    'equipment' => $filters['equipment'] !== '' ? $filters['equipment'] : null,
    'from' => $filters['from'] !== '' ? $filters['from'] : null,
    'to' => $filters['to'] !== '' ? $filters['to'] : null,
    'sort' => $filters['sort'] !== 'created_at' ? $filters['sort'] : null,
    'dir' => $filters['dir'] !== 'DESC' ? $filters['dir'] : null,
];
$hasFilter = array_filter($query, static fn($value) => $value !== null) !== [];
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Suivi du matériel</p>
        <h1><?= $isStaff ? 'Emprunts' : 'Mes emprunts' ?></h1>
        <p class="subtitle">
            <?= $isStaff ? 'Suivez tous les prêts en cours et terminés.' : 'Consultez les équipements qui vous ont été remis et leurs échéances.' ?>
        </p>
    </div>
    <?php if ($isAdmin): ?>
        <div class="page-actions"><a class="btn btn-primary" href="/returns/create"><?= ui_icon('return') ?> Enregistrer un
                retour</a></div>
    <?php endif; ?>
</header>

<form class="toolbar" method="get" action="/loans" data-live-filter="#loans-results" role="search">
    <label class="search-box"><?= ui_icon('search') ?><input type="search" name="search" value="<?= e((string) $filters['search']) ?>" placeholder="Emprunteur ou matériel…" aria-label="Rechercher un emprunt"></label>
    <select class="select" name="status" aria-label="Statut">
        <option value="">Tous les statuts</option>
        <?php foreach ($loanStatuses as $status): ?>
            <option value="<?= (int) $status['id'] ?>" <?= $filters['status'] === (string) $status['id'] ? 'selected' : '' ?>><?= e((string) $status['label']) ?></option>
        <?php endforeach; ?>
    </select>
    <select class="select" name="equipment" aria-label="Équipement">
        <option value="">Tous les équipements</option>
        <?php foreach ($equipmentOptions as $equipment): ?>
            <option value="<?= (int) $equipment['id'] ?>" <?= $filters['equipment'] === (string) $equipment['id'] ? 'selected' : '' ?>><?= e((string) $equipment['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="field"><span>Remis depuis</span><input class="input" type="date" name="from" value="<?= e((string) $filters['from']) ?>" aria-label="Remis depuis"></label>
    <label class="field"><span>Jusqu'au</span><input class="input" type="date" name="to" value="<?= e((string) $filters['to']) ?>" aria-label="Remis jusqu'au"></label>
    <select class="select" name="sort" aria-label="Trier par">
        <option value="created_at" <?= $filters['sort'] === 'created_at' ? 'selected' : '' ?>>Plus récents</option>
        <option value="borrowed_at" <?= $filters['sort'] === 'borrowed_at' ? 'selected' : '' ?>>Date de remise</option>
        <option value="due_at" <?= $filters['sort'] === 'due_at' ? 'selected' : '' ?>>Date de retour</option>
        <option value="status" <?= $filters['sort'] === 'status' ? 'selected' : '' ?>>Statut</option>
        <?php if ($isStaff): ?><option value="borrower" <?= $filters['sort'] === 'borrower' ? 'selected' : '' ?>>Emprunteur</option><?php endif; ?>
    </select>
    <select class="select" name="dir" aria-label="Sens du tri">
        <option value="DESC" <?= $filters['dir'] === 'DESC' ? 'selected' : '' ?>>Décroissant</option>
        <option value="ASC" <?= $filters['dir'] === 'ASC' ? 'selected' : '' ?>>Croissant</option>
    </select>
    <noscript><button class="btn btn-secondary" type="submit">Rechercher</button></noscript>
    <?php if ($hasFilter): ?><a class="catalog-reset" href="/loans" data-reset>Réinitialiser</a><?php endif; ?>
</form>

<div id="loans-results">
<section class="card">
    <?php if (empty($loans)): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= ui_icon('repeat') ?></div>
            <h3><?= $hasFilter ? 'Aucun emprunt trouvé' : 'Aucun emprunt' ?></h3>
            <p><?= $hasFilter ? 'Aucun emprunt ne correspond aux critères choisis.' : 'Aucun matériel n’a encore été remis.' ?></p>
            <?php if ($hasFilter): ?><a class="btn btn-secondary" href="/loans">Réinitialiser les filtres</a><?php elseif (!$isStaff): ?><a class="btn btn-primary" href="/requests/create">Faire une demande</a><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Référence</th><?php if ($isStaff): ?>
                            <th>Emprunteur</th><?php endif; ?>
                        <th>Équipement(s)</th>
                        <th>Date de remise</th>
                        <th>Retour prévu</th>
                        <th>Statut</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($loans as $l): ?>
                        <tr>
                            <td><strong>#<?= (int) $l['id'] ?></strong></td>
                            <?php if ($isStaff): ?>
                                <td><?= e((string) $l['borrower']) ?></td><?php endif; ?>
                            <td class="table-clip"><?= e((string) $l['items']) ?></td>
                            <td><?= e((string) $l['borrowed']) ?></td>
                            <td><?= e((string) $l['due']) ?></td>
                            <td><?= ui_badge($l['status']) ?></td>
                            <td class="actions"><a class="row-link" href="/loans/<?= (int) $l['id'] ?>">Détails
                                    <?= ui_icon('arrow-right', 'icon-sm') ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= ui_pagination($page, $totalPages, $total, '/loans', $query, 'emprunt(s)') ?>
    <?php endif; ?>
</section>
</div>