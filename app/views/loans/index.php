<?php
require_once __DIR__ . '/../partials/helpers.php';

$currentUser = ui_user($currentUser ?? null);
// $isStaff est envoyé par LoanController::index() ; repli sur le rôle de la session.
$isStaff = $isStaff ?? ui_is_staff($currentUser);
$isAdmin = ui_is_admin($currentUser);
$loans = $loans ?? [];
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$total = (int) ($total ?? count($loans));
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

<section class="card">
    <?php if (empty($loans)): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= ui_icon('repeat') ?></div>
            <h3>Aucun emprunt</h3>
            <p>Aucun matériel n'a encore été remis.</p>
            <?php if (!$isStaff): ?><a class="btn btn-primary" href="/requests/create">Faire une demande</a><?php endif; ?>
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
        <?= ui_pagination($page, $totalPages, $total, '/loans', [], 'emprunt(s)') ?>
    <?php endif; ?>
</section>