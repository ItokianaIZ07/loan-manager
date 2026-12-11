<?php
require_once __DIR__ . '/../partials/helpers.php';

$currentUser = ui_user($currentUser ?? null);
$isStaff = ui_is_staff($currentUser);
// $isAdmin est envoyé par LoanController::show() ; repli sur le rôle de la session.
$isAdmin = $isAdmin ?? ui_is_admin($currentUser);
$items = $loan['items'] ?? [];
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Emprunt #<?= (int) $loan['id'] ?></p>
        <h1>Détail de l'emprunt</h1>
        <p class="subtitle">
            <?= ui_badge($loan['status']) ?>
            &nbsp; Remis le <?= e((string) $loan['borrowed']) ?><?= $isAdmin ? ' à ' . e(trim($loan['first_name'] . ' ' . $loan['last_name'])) : '' ?>
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="/loans"><?= ui_icon('arrow-left') ?> <?= $isAdmin ? 'Tous les prêts' : 'Mes emprunts' ?></a>
        <?php if ($isStaff): ?>
            <a class="btn btn-secondary" href="/management/loan/<?= (int) $loan['id'] ?>/edit"><?= ui_icon('edit') ?> Corriger les dates</a>
        <?php endif; ?>
        <?php if ($isAdmin && !empty($loan['pending_items'])): ?>
            <a class="btn btn-primary" href="/returns/create?loan=<?= (int) $loan['id'] ?>"><?= ui_icon('return') ?> Enregistrer un retour</a>
        <?php endif; ?>
    </div>
</header>

<div class="grid grid-main-wide">
    <section class="card">
        <div class="card-header"><h2>Exemplaires attribués</h2></div>
        <?php if (empty($items)): ?>
            <div class="empty-state"><div class="empty-icon"><?= ui_icon('layers') ?></div><h3>Aucun exemplaire</h3><p>Aucun exemplaire associé à ce prêt.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Inventaire</th><th>Équipement</th><th>État à la remise</th><th>Retour</th><?php if ($isStaff): ?><th></th><?php endif; ?></tr></thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><strong class="mono">#<?= (int) $item['id_equipment_unit'] ?></strong></td>
                            <td><?= e((string) $item['equipment_name']) ?></td>
                            <td><?= ui_badge($item['unit_condition']) ?></td>
                            <td><?= !empty($item['is_returned']) ? ui_badge('TERMINE', 'Rendu') : ui_badge('EN_COURS', 'En attente') ?></td>
                            <?php if ($isStaff): ?>
                                <td class="actions"><a class="row-link" href="/management/loan-item/<?= (int) $item['id'] ?>/edit">Corriger <?= ui_icon('arrow-right', 'icon-sm') ?></a></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <aside>
        <section class="card">
            <div class="card-header"><h2>Informations</h2></div>
            <div class="card-body">
                <dl class="kv">
                    <div class="kv-row"><dt>Emprunteur</dt><dd><?= e(trim($loan['first_name'] . ' ' . $loan['last_name'])) ?></dd></div>
                    <div class="kv-row"><dt>Remis le</dt><dd><?= e((string) $loan['borrowed']) ?></dd></div>
                    <div class="kv-row"><dt>Retour prévu</dt><dd><?= e((string) $loan['due']) ?></dd></div>
                    <?php /* Champs facultatifs : affichés seulement si le contrôleur les fournit. */ ?>
                    <?php if (!empty($loan['reason'])): ?><div class="kv-row"><dt>Motif</dt><dd><?= e((string) $loan['reason']) ?></dd></div><?php endif; ?>
                    <?php if (!empty($loan['request_id'])): ?><div class="kv-row"><dt>Demande</dt><dd><a class="link" href="/requests/<?= (int) $loan['request_id'] ?>">#<?= (int) $loan['request_id'] ?></a></dd></div><?php endif; ?>
                </dl>
            </div>
        </section>
    </aside>
</div>
